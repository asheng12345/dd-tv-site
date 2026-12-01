#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
西瓜资源站(xgzy) -> maccms10 自动采集器
========================================
源站   : https://xgzy.tv/api.php/provide/vod/     (备用 caiji.xgzyapi.com，同数据)
目标   : 本站四大主分类  20 电影 / 21 连续剧 / 22 综艺 / 23 动漫 (+54 纪录片)
线路   : 只保留 xiguam3u8（直链 m3u8，CORS *，可直连播）；
         xigua（/play/xxx 网页播放页）会被 normalize_play 自动丢弃，无需解析
范围   : 默认全量翻页（不设页数上限）；调度里走 --hours H 当日增量
排除   : 伦理片 / 短剧大全 / 体育
封面   : 保留源站外链，不下载
特性   : 断点续采、源ID去重、名称+分类去重、老片原线路更新、逐页日志、内存守卫、优雅退出

用法:
  python3 collect_xgzy.py                    # 全量翻页（断点续采）
  python3 collect_xgzy.py --max-pages 500    # 只跑 500 页
  python3 collect_xgzy.py --hours 24         # 当日更新（源站 h= 参数），供每小时调度
  python3 collect_xgzy.py --dry-run          # 只抓取不入库
  python3 collect_xgzy.py --stats            # 打印进度
"""
import dd_config as _cfg
import os
import sys
import json
import time
import re
import signal
import hashlib
import calendar
import subprocess
import urllib.request
import urllib.error
from datetime import datetime

# 复用今日采集的线路原位更新逻辑（merge_dups / ensure_bbblue）
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import collect_today as _ct


# ---------------- 配置 ----------------
API = "https://xgzy.tv/api.php/provide/vod/"
API_FALLBACK = "https://caiji.xgzyapi.com/api.php/provide/vod/"   # 官方 help 给的备用域名
CJFLAG = hashlib.md5(API.encode()).hexdigest()

BASE_DIR = _cfg.BASE_DIR
STATE_FILE = os.path.join(BASE_DIR, "collect_xgzy_state.json")
LOG_FILE = os.path.join(BASE_DIR, "collect_xgzy.log")

DOCKER_DB = _cfg.DOCKER_DB
DB_USER = _cfg.DB_USER
DB_PASS = _cfg.DB_PASS
DB_NAME = _cfg.DB_NAME
PAGE_DELAY = 0.30                     # 每页间隔，避免频控
MAX_RETRY = 3                         # 单页失败重试次数
CHECK_EVERY = 10                      # 每 N 页做一次保护检查
DEFAULT_RECENT_PAGES = 0              # 0 = 不设上限，全量翻页
MEM_FLOOR_MB = 300                    # 可用内存低于此值暂停
LOG_TABLE = "mac_xgzy_log"

UA = ("Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
      "(KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36")

# 源站分类(type_id) -> 本站 type_id ；None = 跳过
# 源站分类树（实测 49 类）：
#   1 电影片  → 子类 6 动作/7 喜剧/8 爱情/9 科幻/10 恐怖/11 剧情/12 战争/37 动画片, 20 记录片, 34 伦理片
#   2 连续剧  → 子类 13 国产/14 香港/15 韩国/16 欧美/21 台湾/22 日本/23 海外/24 泰国
#   3 综艺片  → 子类 25 大陆/26 港台/27 日韩/28 欧美
#   4 动漫片  → 子类 29 国产/30 日韩/31 欧美/32 港台/33 海外
#   36 短剧   → 子类 38-45
#   46 体育   → 子类 47 足球/48 篮球
SRC_TO_LOCAL = {
    1: 20, 6: 20, 7: 20, 8: 20, 9: 20, 10: 20, 11: 20, 12: 20, 37: 20,
    20: 54,                                  # 记录片
    34: None,                                # 伦理片 → 跳过
    2: 21, 13: 21, 14: 21, 15: 21, 16: 21, 21: 21, 22: 21, 23: 21, 24: 21,
    3: 22, 25: 22, 26: 22, 27: 22, 28: 22,
    4: 23, 29: 23, 30: 23, 31: 23, 32: 23, 33: 23,
    36: None, 38: None, 39: None, 40: None, 41: None, 42: None,
    43: None, 44: None, 45: None,            # 短剧大全 → 跳过
    46: None, 47: None, 48: None,            # 体育 → 跳过
}
LOCAL_NAME = {20: "电影", 21: "连续剧", 22: "综艺", 23: "动漫", 54: "纪录片"}

# 需要入库的字段（与 mac_vod 列一一对应）
FIELDS = [
    "type_id", "type_id_1", "vod_name", "vod_sub", "vod_en", "vod_status",
    "vod_letter", "vod_color", "vod_tag", "vod_class",
    "vod_pic", "vod_pic_thumb", "vod_pic_slide", "vod_pic_original",
    "vod_actor", "vod_director", "vod_writer", "vod_blurb", "vod_remarks",
    "vod_pubdate", "vod_publish_time", "vod_total", "vod_serial",
    "vod_area", "vod_lang", "vod_year", "vod_version", "vod_state",
    "vod_isend", "vod_level", "vod_duration",
    "vod_score", "vod_score_all", "vod_score_num",
    "vod_time", "vod_time_add", "vod_time_make",
    "vod_content", "vod_play_from", "vod_play_server", "vod_play_note",
    "vod_play_url",
    "vod_down_from", "vod_down_server", "vod_down_note", "vod_down_url",
    "vod_plot_name", "vod_plot_detail",
]


# ---------------- 工具 ----------------
def log(msg):
    line = "[%s] %s" % (datetime.now().strftime("%Y-%m-%d %H:%M:%S"), msg)
    print(line, flush=True)
    try:
        with open(LOG_FILE, "a", encoding="utf-8") as f:
            f.write(line + "\n")
    except Exception:
        pass


def esc(v):
    """MySQL 字符串转义"""
    if v is None:
        return "''"
    s = str(v)
    s = s.replace("\\", "\\\\").replace("'", "\\'")
    s = s.replace("\n", "\\n").replace("\r", "\\r").replace("\t", "\\t")
    s = s.replace("\x00", "").replace("\x1a", "")
    return "'" + s + "'"


def clean(s, limit=None):
    """清理零宽字符与首尾空白"""
    if s is None:
        return ""
    s = re.sub(r"[\u200b\u200c\u200d\ufeff\u00a0]", "", str(s)).strip()
    if limit and len(s) > limit:
        s = s[:limit]
    return s


def mysql(sql, timeout=180):
    """通过 docker exec 执行 SQL，返回 stdout（-N -B 制表符分隔）"""
    cmd = [
        "sudo", "docker", "exec", "-i", DOCKER_DB,
        "mysql", "-u" + DB_USER, "-p" + DB_PASS,
        "--default-character-set=utf8mb4", "-N", "-B", DB_NAME,
    ]
    p = subprocess.run(cmd, input=sql.encode("utf-8"),
                       capture_output=True, timeout=timeout)
    if p.returncode != 0:
        err = p.stderr.decode("utf-8", "replace")
        hits = [l.strip() for l in err.splitlines() if "ERROR" in l.upper()]
        raise RuntimeError("MySQL 错误: " + (hits[0] if hits else err[:400]))
    return p.stdout.decode("utf-8", "replace")


def mem_available_mb():
    try:
        with open("/proc/meminfo") as f:
            for line in f:
                if line.startswith("MemAvailable:"):
                    return int(line.split()[1]) // 1024
    except Exception:
        pass
    return 9999


def wait_for_memory():
    """可用内存不足时暂停等待，最多等 10 分钟"""
    waited = 0
    while mem_available_mb() < MEM_FLOOR_MB:
        if waited == 0:
            log("!! 可用内存 %dMB < %dMB，暂停等待…" % (mem_available_mb(), MEM_FLOOR_MB))
        time.sleep(20)
        waited += 20
        if waited >= 600:
            log("!! 等待超时，安全退出（断点已保存）")
            return False
    if waited:
        log("   内存恢复 %dMB，继续" % mem_available_mb())
    return True


def fetch(page, hours=0):
    """抓一页；hours>0 时只取最近 N 小时更新的数据。主域名多次失败后自动切备用域名。"""
    last = None
    for base in (API, API_FALLBACK):
        url = "%s?ac=detail&pg=%d" % (base, page)
        if hours:
            url += "&h=%d" % hours
        for attempt in range(1, MAX_RETRY + 1):
            try:
                req = urllib.request.Request(url, headers={
                    "User-Agent": UA,
                    "Accept": "application/json, text/plain, */*",
                })
                with urllib.request.urlopen(req, timeout=45) as r:
                    body = r.read().decode("utf-8", "replace")
                return json.loads(body)
            except Exception as e:
                last = e
                if attempt < MAX_RETRY:
                    time.sleep(1.5 * attempt)
        log("   !! 主域名失败，切换备用域名 %s" % base)
    raise RuntimeError("抓取失败 pg=%s h=%s : %s" % (page, hours, last))


def bj_ts(s):
    """源站时间为北京时间(UTC+8)，换算成标准 unix 时间戳（不依赖本机时区）"""
    s = clean(s)
    if not s:
        return 0
    for fmt in ("%Y-%m-%d %H:%M:%S", "%Y-%m-%d", "%Y/%m/%d %H:%M:%S"):
        try:
            dt = datetime.strptime(s, fmt)
            return int(calendar.timegm(dt.timetuple()) - 8 * 3600)
        except Exception:
            continue
    return 0


def now_ts():
    return int(time.time())


# ---------------- 状态 ----------------
def load_state():
    if os.path.isfile(STATE_FILE):
        try:
            with open(STATE_FILE, encoding="utf-8") as f:
                st = json.load(f)
            for k, v in (("total_scanned", 0), ("total_inserted", 0),
                         ("total_skipped", 0), ("total_updated", 0),
                         ("total_merged", 0), ("cursor", {}),
                         ("paused", False), ("pause_reason", ""),
                         ("done", False), ("last_update", ""),
                         ("base_bytes", 0)):
                st.setdefault(k, v)
            return st
        except Exception:
            pass
    return {
        "started_at": datetime.now().strftime("%Y-%m-%d %H:%M:%S"),
        "base_bytes": table_bytes(),
        "total_scanned": 0,
        "total_inserted": 0,
        "total_skipped": 0,
        "total_updated": 0,
        "total_merged": 0,
        "cursor": {},
        "paused": False,
        "pause_reason": "",
        "done": False,
        "last_update": "",
    }


def save_state(st):
    st["last_update"] = datetime.now().strftime("%Y-%m-%d %H:%M:%S")
    tmp = STATE_FILE + ".tmp"
    with open(tmp, "w", encoding="utf-8") as f:
        json.dump(st, f, ensure_ascii=False, indent=2)
    os.replace(tmp, STATE_FILE)


def table_bytes():
    out = mysql("SELECT IFNULL(data_length,0)+IFNULL(index_length,0) "
                "FROM information_schema.tables "
                "WHERE table_schema='%s' AND table_name='mac_vod';" % DB_NAME)
    return int(out.strip() or 0)


# ---------------- 入库 ----------------
def ensure_log_table():
    mysql(
        "CREATE TABLE IF NOT EXISTS `%s` ("
        " `src_id` INT UNSIGNED NOT NULL COMMENT '源站vod_id',"
        " `vod_id` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '本地vod_id',"
        " `src_type_id` SMALLINT UNSIGNED NOT NULL DEFAULT 0,"
        " `local_type_id` SMALLINT UNSIGNED NOT NULL DEFAULT 0,"
        " `vod_name` VARCHAR(255) NOT NULL DEFAULT '',"
        " `add_time` INT UNSIGNED NOT NULL DEFAULT 0,"
        " PRIMARY KEY (`src_id`),"
        " KEY `vod_id` (`vod_id`),"
        " KEY `local_type_id` (`local_type_id`)"
        ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='XGZY西瓜资源采集记录';" % LOG_TABLE
    )


def existing_src(ids):
    if not ids:
        return set()
    sql = "SELECT src_id FROM `%s` WHERE src_id IN (%s);" % (
        LOG_TABLE, ",".join(str(int(i)) for i in ids))
    return {int(x) for x in mysql(sql).split() if x.strip().isdigit()}


def existing_vod_map(ids):
    if not ids:
        return {}
    out = mysql("SELECT src_id,vod_id FROM `%s` WHERE src_id IN (%s)" % (
        LOG_TABLE, ",".join(str(int(i)) for i in ids)))
    res = {}
    for line in out.splitlines():
        p = line.split("\t")
        if len(p) >= 2 and p[0].isdigit() and p[1].isdigit():
            res[int(p[0])] = int(p[1])
    return res


def existing_names(names):
    """已存在 (name, type_id) -> 年份集合"""
    if not names:
        return {}
    sql = ("SELECT CONCAT_WS(0x1f, vod_name, type_id, vod_year) "
           "FROM mac_vod WHERE vod_name IN (%s);" % (
               ",".join(esc(n) for n in names)))
    out = mysql(sql)
    res = {}
    for line in out.splitlines():
        p = line.split("\x1f")
        if len(p) < 3:
            continue
        res.setdefault((p[0], p[1].strip()), set()).add((p[2] or "").strip())
    return res


# 第 1 条线路即默认入口(sid=1)，保证可播；bfzym3u8 排在既有主源之后
PLAYER_PRIORITY = {"lzm3u8": 800, "hnm3u8": 795, "dbm3u8": 796,
                   "yym3u8": 790, "no": 780, "bfzym3u8": 770,
                   "xiguam3u8": 765}
_PLAYABLE_EXT = (".m3u8", ".mp4", ".mkv", ".flv", ".ts")


def normalize_play(pf, pu, ps, pn):
    """规整播放线路：丢弃不可播段 + 按播放器优先级排序"""
    fl = (pf or "").split("$$$")
    ul = (pu or "").split("$$$")
    sl = (ps or "").split("$$$")
    nl = (pn or "").split("$$$")
    keep = []
    for i, f in enumerate(fl):
        if not f:
            continue
        u = ul[i] if i < len(ul) else ""
        first = u.split("#")[0] if u else ""
        url = first.partition("$")[2].strip().lower()
        if not url or (f != "tw" and not any(x in url for x in _PLAYABLE_EXT)):
            continue
        keep.append((f, u,
                     (sl[i] if i < len(sl) and sl[i] else "no"),
                     (nl[i] if i < len(nl) else "")))
    if not keep:
        return fl, ul, sl, nl
    keep.sort(key=lambda k: -PLAYER_PRIORITY.get(k[0], 0))
    return ([k[0] for k in keep], [k[1] for k in keep],
            [k[2] for k in keep], [k[3] for k in keep])


def build_row(it, local_tid, now):
    ts = bj_ts(it.get("vod_time")) or now
    it = dict(it)
    _f, _u, _s, _n = normalize_play(it.get("vod_play_from"), it.get("vod_play_url"),
                                    it.get("vod_play_server"), it.get("vod_play_note"))
    it["vod_play_from"] = "$$$".join(_f)
    it["vod_play_url"] = "$$$".join(_u)
    it["vod_play_server"] = "$$$".join(_s)
    it["vod_play_note"] = "$$$".join(_n)
    return {
        "type_id": local_tid,
        "type_id_1": local_tid,
        "vod_name": clean(it.get("vod_name"), 255),
        "vod_sub": clean(it.get("vod_sub"), 255),
        "vod_en": clean(it.get("vod_en"), 255),
        "vod_status": 1,
        "vod_letter": clean(it.get("vod_letter"), 1),
        "vod_color": clean(it.get("vod_color"), 6),
        "vod_tag": clean(it.get("vod_tag"), 100),
        "vod_class": clean(it.get("vod_class"), 255),
        "vod_pic": clean(it.get("vod_pic"), 1024),
        "vod_pic_thumb": clean(it.get("vod_pic_thumb"), 1024),
        "vod_pic_slide": clean(it.get("vod_pic_slide"), 1024),
        "vod_pic_original": clean(it.get("vod_pic_original"), 1024),
        "vod_actor": clean(it.get("vod_actor"), 255),
        "vod_director": clean(it.get("vod_director"), 255),
        "vod_writer": clean(it.get("vod_writer"), 100),
        "vod_blurb": clean(it.get("vod_blurb"), 255),
        "vod_remarks": clean(it.get("vod_remarks"), 100),
        "vod_pubdate": clean(it.get("vod_pubdate"), 100),
        "vod_publish_time": ts,
        "vod_total": int(it.get("vod_total") or 0),
        "vod_serial": clean(it.get("vod_serial"), 20) or "0",
        "vod_area": clean(it.get("vod_area"), 20),
        "vod_lang": clean(it.get("vod_lang"), 10),
        "vod_year": clean(it.get("vod_year"), 10),
        "vod_version": clean(it.get("vod_version"), 30),
        "vod_state": clean(it.get("vod_state"), 30),
        "vod_isend": int(it.get("vod_isend") or 0),
        "vod_level": int(it.get("vod_level") or 0),
        "vod_duration": clean(it.get("vod_duration"), 10),
        "vod_score": min(float(it.get("vod_score") or 0), 99.9),
        "vod_score_all": int(it.get("vod_score_all") or 0),
        "vod_score_num": int(it.get("vod_score_num") or 0),
        "vod_time": ts,
        "vod_time_add": now,
        "vod_time_make": now,
        "vod_content": it.get("vod_content") or "",
        "vod_play_from": clean(it.get("vod_play_from"), 255),
        "vod_play_server": clean(it.get("vod_play_server"), 255),
        "vod_play_note": clean(it.get("vod_play_note"), 255),
        "vod_play_url": it.get("vod_play_url") or "",
        "vod_down_from": clean(it.get("vod_down_from"), 255),
        "vod_down_server": clean(it.get("vod_down_server"), 255),
        "vod_down_note": clean(it.get("vod_down_note"), 255),
        "vod_down_url": it.get("vod_down_url") or "",
        "vod_plot_name": it.get("vod_plot_name") or "",
        "vod_plot_detail": it.get("vod_plot_detail") or "",
    }


def insert_rows(rows, meta, now):
    """批量插入，并写入采集日志表；返回插入数量"""
    if not rows:
        return 0
    cols = ",".join("`%s`" % f for f in FIELDS)
    values = []
    for r in rows:
        vals = []
        for f in FIELDS:
            v = r[f]
            if isinstance(v, bool):
                vals.append("1" if v else "0")
            elif isinstance(v, (int, float)):
                vals.append(repr(v) if isinstance(v, float) else str(v))
            else:
                vals.append(esc(v))
        values.append("(" + ",".join(vals) + ")")
    sql = "INSERT INTO mac_vod (%s) VALUES %s;" % (cols, ",".join(values))

    out = mysql(sql + "\nSELECT LAST_INSERT_ID();")
    first_id = 0
    for tok in out.split():
        if tok.strip().isdigit():
            first_id = int(tok)
    if not first_id:
        return 0

    logs = []
    for i, r in enumerate(rows):
        sid, stid = meta[i]
        logs.append("(%d,%d,%d,%d,%s,%d)" % (
            sid, first_id + i, stid, r["type_id"], esc(r["vod_name"]), now))
    mysql("INSERT INTO `%s` (src_id,vod_id,src_type_id,local_type_id,vod_name,add_time) "
          "VALUES %s;" % (LOG_TABLE, ",".join(logs)))
    return len(rows)


def merge_dups(dup_rows, local_tid):
    """同名同分类已存在：把本源新增线路追加进去（多线路并存，幂等）"""
    names = [r["vod_name"] for r in dup_rows]
    if not names:
        return 0
    sql = ("SELECT CONCAT_WS(0x1f, vod_id, vod_name, vod_year, vod_play_from, "
           "vod_play_url, vod_play_server, vod_play_note) FROM mac_vod "
           "WHERE type_id=%d AND vod_name IN (%s);"
           % (local_tid, ",".join(esc(n) for n in names)))
    out = mysql(sql)
    exist = {}
    for line in out.splitlines():
        p = line.split("\x1f")
        if len(p) < 7:
            continue
        exist.setdefault(p[1], []).append(
            ((p[2] or "").strip(), p[0], p[3], p[4], p[5], p[6]))
    ups, cnt = [], 0
    for r in dup_rows:
        lst = exist.get(r["vod_name"]) or []
        sy = clean(r.get("vod_year"))
        hit = None
        for e in lst:
            if sy and e[0] == sy:
                hit = e
                break
        if hit is None:
            for e in lst:
                if not e[0]:
                    hit = e
                    break
        if hit is None and len(lst) == 1:
            hit = lst[0]
        if not hit:
            continue
        _yr, vid, v_from, v_url, v_srv, v_note = hit
        f_list = (v_from or "").split("$$$")
        u_list = (v_url or "").split("$$$")
        s_list = (v_srv or "").split("$$$")
        n_list = (v_note or "").split("$$$")
        base = 0 if (len(f_list) == 1 and f_list[0] == "") else len(f_list)
        while len(u_list) < base:
            u_list.append("")
        while len(s_list) < base:
            s_list.append("no")
        while len(n_list) < base:
            n_list.append("")
        s_from = (r["vod_play_from"] or "").split("$$$")
        s_url = (r["vod_play_url"] or "").split("$$$")
        s_srv = (r["vod_play_server"] or "").split("$$$")
        s_note = (r["vod_play_note"] or "").split("$$$")
        added = 0
        for k, fk in enumerate(s_from):
            if not fk or fk in f_list:
                continue
            f_list.append(fk)
            u_list.append(s_url[k] if k < len(s_url) else "")
            s_list.append(s_srv[k] if (k < len(s_srv) and s_srv[k]) else "no")
            n_list.append(s_note[k] if k < len(s_note) else "")
            added += 1
        if not added:
            continue
        f_list, u_list, s_list, n_list = normalize_play(
            "$$$".join(f_list), "$$$".join(u_list),
            "$$$".join(s_list), "$$$".join(n_list))
        ups.append("UPDATE mac_vod SET vod_play_from=%s, vod_play_url=%s, "
                   "vod_play_server=%s, vod_play_note=%s WHERE vod_id=%s;" % (
                       esc("$$$".join(f_list)), esc("$$$".join(u_list)),
                       esc("$$$".join(s_list)), esc("$$$".join(n_list)), vid))
        cnt += added
    if ups:
        mysql("\n".join(ups))
    return cnt


# ---------------- 主流程 ----------------
STOP = {"flag": False}


def on_signal(signum, frame):
    STOP["flag"] = True
    log("收到退出信号，完成后将保存断点退出")


def stats(st):
    cur = table_bytes()
    delta = cur - (st.get("base_bytes") or cur)
    log("=" * 62)
    log("已扫描 %d 部 | 入库 %d 部 | 老片更新 %d 部 | 合并线路 %d | 跳过 %d 部" %
        (st["total_scanned"], st["total_inserted"],
         st.get("total_updated", 0), st.get("total_merged", 0), st["total_skipped"]))
    log("当前 mac_vod 体积 %.2f MB | 相对基线 %+.2f MB" % (cur / 1024 / 1024, delta / 1024 / 1024))
    log("断点: %s" % (", ".join("%s->第%s页" % (k, v) for k, v in
                                sorted(st["cursor"].items())) or "无"))
    log("=" * 62)


def main():
    global STATE_FILE
    dry = "--dry-run" in sys.argv
    no_merge = "--no-merge" in sys.argv      # 跳过「同名片补线路」(大量 UPDATE 大表，慢且有 IO 风险)
    max_pages = 0
    hours = 0
    for i, a in enumerate(sys.argv):
        if a == "--max-pages" and i + 1 < len(sys.argv):
            max_pages = int(sys.argv[i + 1])
        if a == "--hours" and i + 1 < len(sys.argv):
            hours = int(sys.argv[i + 1])
    if dry:
        STATE_FILE = os.path.join(BASE_DIR, "collect_xgzy_state.dry.json")
    st = load_state()

    if "--stats" in sys.argv:
        stats(st)
        return 0

    signal.signal(signal.SIGTERM, on_signal)
    signal.signal(signal.SIGINT, on_signal)

    if not wait_for_memory():
        return 0
    ensure_log_table()

    mode_key = "h%d" % hours if hours else "recent"
    if not max_pages:
        max_pages = DEFAULT_RECENT_PAGES if not hours else 0

    log("=" * 62)
    log("西瓜资源采集启动%s | 模式=%s%s" % (
        " (DRY-RUN 不入库)" if dry else "", mode_key,
        (" 上限 %d 页" % max_pages) if max_pages else (" 按 h=%dh 全量" % hours)))
    log("源站 %s" % API)
    log("内存可用 %dMB | mac_vod %.1f MB | 补线路=%s" % (
        mem_available_mb(), table_bytes() / 1024 / 1024, "关(--no-merge)" if no_merge else "开"))

    page = int(st["cursor"].get(mode_key, 1))
    pages_run = 0
    log("-- 从第 %d 页开始" % page)

    while True:
        if STOP["flag"]:
            log("   已请求退出，保存断点于第 %d 页" % page)
            break

        try:
            data = fetch(page, hours)
        except Exception as e:
            log("   !! %s ，停止本次采集" % e)
            break

        lst = data.get("list") or []
        pagecount = int(data.get("pagecount") or 0)
        if not lst:
            log("   第 %d 页无数据，采集结束（源站共 %d 页）" % (page, pagecount))
            st["cursor"].pop(mode_key, None)
            save_state(st)
            break

        now = now_ts()
        cand, meta = [], []
        for it in lst:
            sid = it.get("vod_id")
            stid = it.get("type_id")
            if not sid or not stid:
                st["total_skipped"] += 1
                continue
            local_tid = SRC_TO_LOCAL.get(int(stid))
            if local_tid is None:
                st["total_skipped"] += 1
                continue
            nm = clean(it.get("vod_name"))
            if not nm:
                st["total_skipped"] += 1
                continue
            cand.append((it, local_tid))
            meta.append((int(sid), int(stid)))

        st["total_scanned"] += len(lst)

        if cand:
            # 去重 1: 源ID（一次查询同时拿到「已存在集合」与「src->vod 映射」，省一次 docker exec）
            vid_map = existing_vod_map([m[0] for m in meta])
            have = set(vid_map.keys())
            # 去重 2: 名称+分类
            rows_tmp = [build_row(it, lt, now) for it, lt in cand]
            have_name = existing_names([r["vod_name"] for r in rows_tmp])

            pick_rows, pick_meta, dup_rows, upd_rows = [], [], [], []
            for i, r in enumerate(rows_tmp):
                sid, stid = meta[i]
                lt = cand[i][1]
                if sid in have:
                    if vid_map.get(sid):
                        # 关键：collect_today.merge_dups 依赖 _target_vod_id 做精确命中，
                        # 不设置会退化成同名猜测（同名/跨分类时匹配不到 → 集数永远不更新）
                        r["_target_vod_id"] = vid_map[sid]
                        upd_rows.append((r, lt))
                    else:
                        st["total_skipped"] += 1
                    continue
                _k = (r["vod_name"], str(lt))
                if _k in have_name:
                    _yrs = have_name[_k]
                    _sy = clean(r.get("vod_year"))
                    if (not _sy) or (not _yrs) or (_sy in _yrs) or ("" in _yrs):
                        if no_merge:
                            st["total_skipped"] += 1
                        else:
                            dup_rows.append((r, lt))
                        continue
                pick_rows.append(r)
                pick_meta.append(meta[i])

            # 同名片：按本地分类分组追加线路（--no-merge 时跳过，只采新片）
            if dup_rows and not dry and not no_merge:
                by_tid = {}
                for r, lt in dup_rows:
                    by_tid.setdefault(lt, []).append(r)
                for lt, rs in by_tid.items():
                    try:
                        _m = merge_dups(rs, lt)
                        st["total_merged"] = st.get("total_merged", 0) + _m
                    except Exception as e:
                        log("   !! 合并线路失败 第 %d 页: %s" % (page, e))

            if upd_rows and not dry:
                by_tid = {}
                for r, lt in upd_rows:
                    by_tid.setdefault(lt, []).append(r)
                for lt, rs in by_tid.items():
                    try:
                        _aff = _ct.merge_dups(rs, lt)
                        st["total_updated"] = st.get("total_updated", 0) + len(_aff)
                        if _aff:
                            _ct.ensure_bbblue(_aff)
                    except Exception as e:
                        log("   !! 老片集数更新失败 第 %d 页: %s" % (page, e))

            if pick_rows:
                if dry:
                    log("   [dry] 第 %d 页可入库 %d 部：%s" %
                        (page, len(pick_rows),
                         " / ".join(r["vod_name"] for r in pick_rows[:3])))
                else:
                    try:
                        n = insert_rows(pick_rows, pick_meta, now)
                        st["total_inserted"] += n
                        log("   第 %d/%d 页 入库 %d 部（候选 %d，累计 %d）" %
                            (page, pagecount, n, len(cand), st["total_inserted"]))
                    except Exception as e:
                        log("   !! 入库失败 第 %d 页: %s" % (page, e))

        page += 1
        pages_run += 1
        st["cursor"][mode_key] = page
        save_state(st)

        if max_pages and pages_run >= max_pages:
            log("   已达上限 %d 页，停止（非完成状态，下次从这里续采）" % max_pages)
            stats(st)
            return 0
        if pagecount and page > pagecount:
            log("   翻页结束（源站共 %d 页）" % pagecount)
            st["cursor"].pop(mode_key, None)
            save_state(st)
            break

        if pages_run % CHECK_EVERY == 0:
            if not wait_for_memory():
                save_state(st)
                return 0

        time.sleep(PAGE_DELAY)

    save_state(st)
    if STOP["flag"]:
        log("已按请求中断，断点已保存，下次运行自动续采")
    stats(st)
    return 0


if __name__ == "__main__":
    try:
        sys.exit(main())
    except Exception as e:
        log("FATAL: %s" % e)
        import traceback
        log(traceback.format_exc()[:1500])
        sys.exit(1)
