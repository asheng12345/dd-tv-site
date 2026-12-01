#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
360资源 -> maccms10 自动采集器
========================================
源站   : https://www.360zy.com/api.php/provide/vod/
目标   : 本站四大主分类  20 电影 / 21 连续剧 / 22 综艺 / 23 动漫
范围   : 电影片系 / 连续剧系 / 综艺系 / 动漫系 / 纪录片 (排除 伦理片/体育/NBA/足球/篮球/未分类/短剧系)
闸门   : 数据库增量达到 10 GiB 立即暂停并记录
封面   : 保留源站外链，不下载
特性   : 断点续采、源ID去重、名称+分类去重、逐页日志、优雅退出

用法:
  python3 collect_lz.py            # 正式采集（可反复运行，自动续采）
  python3 collect_lz.py --dry-run  # 只抓取不入库，验证链路
  python3 collect_lz.py --stats    # 打印当前进度与体积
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
API = "https://www.360zy.com/api.php/provide/vod/"
CJFLAG = hashlib.md5(API.encode()).hexdigest()

BASE_DIR = _cfg.BASE_DIR
STATE_FILE = os.path.join(BASE_DIR, "collect_360zy_state.json")
LOG_FILE = os.path.join(BASE_DIR, "collect_360zy.log")

DOCKER_DB = _cfg.DOCKER_DB
DB_USER = _cfg.DB_USER
DB_PASS = _cfg.DB_PASS
DB_NAME = _cfg.DB_NAME
QUOTA_BYTES = 10 * 1024 ** 3          # 10 GiB 闸门
PAGE_DELAY = 0.30                     # 每页间隔，避免频控
MAX_RETRY = 3                         # 单页失败重试次数
CHECK_EVERY = 5                       # 每 N 页做一次体积闸门检查
LOG_TABLE = "mac_360zy_log"

UA = ("Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
      "(KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36")

# 源分类 -> 本站 type_id  （360zy 父类 t=1..4 无影片，只采子类）
# 电影   -> 20 : 6动作/7喜剧/8爱情/9科幻/10恐怖/11剧情/12战争/20惊悚/21家庭/22古装
#                 /23历史/24悬疑/25犯罪/26灾难/45西部/28短片
# 连续剧 -> 21 : 13国产/14香港/15韩国/16欧美/30台湾/31日本/32海外/33泰国
# 综艺   -> 22 : 34大陆/35港台/36日韩/37欧美
# 动漫   -> 23 : 29动画片/38国产/39欧美/40日韩
# 纪录片 -> 54 : 27纪录片
# 跳过   : 5伦理/17体育/18NBA/41足球/42篮球/43未分类/46-53 短剧系
TYPE_PLAN = [
    (20, [6, 7, 8, 9, 10, 11, 12, 20, 21, 22, 23, 24, 25, 26, 45, 28]),
    (21, [13, 14, 15, 16, 30, 31, 32, 33]),
    (22, [34, 35, 36, 37]),
    (23, [29, 38, 39, 40]),
    (54, [27]),
]
SKIP_TYPES = [5, 17, 18, 41, 42, 43, 46, 47, 48, 49, 50, 51, 52, 53]
LOCAL_NAME = {20: "电影", 21: "连续剧", 22: "综艺", 23: "动漫", 54: "纪录片"}
SRC_TO_LOCAL = {}
for _lt, _ids in TYPE_PLAN:
    for _sid in _ids:
        SRC_TO_LOCAL[_sid] = _lt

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


def table_bytes():
    """mac_vod 数据+索引实际字节数"""
    out = mysql("SELECT IFNULL(data_length,0)+IFNULL(index_length,0) "
                "FROM information_schema.tables "
                "WHERE table_schema='%s' AND table_name='mac_vod';" % DB_NAME)
    return int(out.strip() or 0)


def fetch(tid, page):
    url = "%s?ac=videolist&t=%d&pg=%d" % (API, tid, page)
    last = None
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
    raise RuntimeError("抓取失败 t=%s pg=%s : %s" % (tid, page, last))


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
                return json.load(f)
        except Exception:
            pass
    return {
        "started_at": datetime.now().strftime("%Y-%m-%d %H:%M:%S"),
        "base_bytes": table_bytes(),
        "quota_bytes": QUOTA_BYTES,
        "total_scanned": 0,
        "total_inserted": 0,
        "total_skipped": 0,
        "cursor": {},
        "finished_types": [],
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
        ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='360资源采集记录';" % LOG_TABLE
    )


def existing_src(ids):
    if not ids:
        return set()
    sql = "SELECT src_id FROM `%s` WHERE src_id IN (%s);" % (
        LOG_TABLE, ",".join(str(int(i)) for i in ids))
    out = mysql(sql)
    return {int(x) for x in out.split() if x.strip().isdigit()}


def existing_vod_map(ids):
    """源站 ID -> 本站 ID 精确映射（来自本采集器日志表）"""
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



PLAYER_PRIORITY = {"lzm3u8": 800, "hnm3u8": 795, "yym3u8": 790, "360zy": 785, "no": 780}
_PLAYABLE_EXT = (".m3u8", ".mp4", ".mkv", ".flv", ".ts")


def normalize_play(pf, pu, ps, pn):
    """规整播放线路：
       1) 丢弃不可播段（空源 / 网页分享页，前台无法直连播放）
       2) 按播放器优先级排序，保证第 1 条线路即默认入口 sid=1 可播
    """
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
        if not url or not any(x in url for x in _PLAYABLE_EXT):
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

    # 写采集日志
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
        if len(f_list) == 1 and f_list[0] == "":
            base = 0
        else:
            base = len(f_list)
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
    delta = cur - st["base_bytes"]
    pct = delta * 100.0 / st["quota_bytes"]
    log("=" * 62)
    log("已扫描 %d 部 | 已入库 %d 部 | 跳过 %d 部" %
        (st["total_scanned"], st["total_inserted"], st["total_skipped"]))
    log("当前 mac_vod 体积 %.2f MB" % (cur / 1024 / 1024))
    log("相对基线增量 %.2f MB / 闸门 %.0f GB (%.3f%%)" %
        (delta / 1024 / 1024, st["quota_bytes"] / 1024 ** 3, pct))
    log("状态: %s" % ("已完成" if st["done"] else
                      ("已暂停: " + st["pause_reason"] if st["paused"] else "采集中")))
    if st["cursor"]:
        log("断点: " + ", ".join("%s->第%s页" % (k, v) for k, v in
                                 sorted(st["cursor"].items(), key=lambda x: int(x[0]))))
    log("=" * 62)


def main():
    global STATE_FILE
    dry = "--dry-run" in sys.argv
    max_pages = 0
    for i, a in enumerate(sys.argv):
        if a == "--max-pages" and i + 1 < len(sys.argv):
            max_pages = int(sys.argv[i + 1])
    if dry:
        # 试跑使用独立状态文件，绝不动正式断点
        STATE_FILE = os.path.join(BASE_DIR, "collect_lz_state.dry.json")
    st = load_state()

    if "--stats" in sys.argv:
        stats(st)
        return 0

    signal.signal(signal.SIGTERM, on_signal)
    signal.signal(signal.SIGINT, on_signal)

    ensure_log_table()
    log("=" * 62)
    log("360资源采集启动%s" % (" (DRY-RUN 不入库)" if dry else ""))
    log("源站 %s" % API)
    log("闸门 %.0f GB | 基线 %.2f MB | 覆盖分类 %s" %
        (st["quota_bytes"] / 1024 ** 3, st["base_bytes"] / 1024 / 1024,
         ",".join(str(t) for t in sorted(LOCAL_NAME))))

    if st["done"]:
        log("上次已全部采完，无需重复采集。如需重跑请删除 %s" % STATE_FILE)
        stats(st)
        return 0
    if st["paused"]:
        log("上次因【%s】暂停。本次继续尝试（已达闸门会立即再次暂停）" % st["pause_reason"])
        st["paused"] = False

    page_buffer = 0
    pages_run = 0

    for local_tid, src_ids in TYPE_PLAN:
        for src_tid in src_ids:
            key = str(src_tid)
            if key in st["finished_types"]:
                continue
            if STOP["flag"]:
                break

            page = int(st["cursor"].get(key, 1))
            log("-- 开始 源分类 %d -> 本站 %d %s ，从第 %d 页" %
                (src_tid, local_tid, LOCAL_NAME[local_tid], page))

            while True:
                if STOP["flag"]:
                    log("   已请求退出，保存断点于第 %d 页" % page)
                    break
                try:
                    data = fetch(src_tid, page)
                except Exception as e:
                    log("   !! %s ，跳过该分类" % e)
                    break

                lst = data.get("list") or []
                pagecount = int(data.get("pagecount") or 0)
                if not lst:
                    log("   第 %d 页无数据，该分类结束（共 %d 页）" % (page, pagecount))
                    st["finished_types"].append(key)
                    st["cursor"].pop(key, None)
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
                    if int(stid) != src_tid:          # 只保留本分类
                        st["total_skipped"] += 1
                        continue
                    if int(stid) in SKIP_TYPES:       # 排除敏感/无关分类
                        st["total_skipped"] += 1
                        continue
                    nm = clean(it.get("vod_name"))
                    if not nm:
                        st["total_skipped"] += 1
                        continue
                    cand.append(it)
                    meta.append((int(sid), int(stid)))

                st["total_scanned"] += len(lst)

                if cand:
                    # 去重 1: 源ID
                    have = existing_src([m[0] for m in meta])
                    vid_map = existing_vod_map([m[0] for m in meta])
                    # 去重 2: 名称+分类
                    rows_tmp = [build_row(it, local_tid, now) for it in cand]
                    names = [r["vod_name"] for r in rows_tmp]
                    have_name = existing_names(names)

                    pick_rows, pick_meta, dup_rows, upd_rows = [], [], [], []
                    for i, r in enumerate(rows_tmp):
                        sid, stid = meta[i]
                        if sid in have:
                            # 已采老片：按精确映射更新最新集数，不再跳过
                            if vid_map.get(sid):
                                r["_target_vod_id"] = vid_map[sid]
                                upd_rows.append(r)
                            else:
                                st["total_skipped"] += 1
                            continue
                        _k = (r["vod_name"], str(local_tid))
                        if _k in have_name:
                            _yrs = have_name[_k]
                            _sy = clean(r.get("vod_year"))
                            if (not _sy) or (not _yrs) or (_sy in _yrs) or ("" in _yrs):
                                dup_rows.append(r)
                                continue
                        pick_rows.append(r)
                        pick_meta.append(meta[i])
                    if dup_rows and not dry:
                        try:
                            _m = merge_dups(dup_rows, local_tid)
                            st["total_merged"] = st.get("total_merged", 0) + _m
                        except Exception as e:
                            log("   !! 合并线路失败 第 %d 页: %s" % (page, e))

                    if upd_rows:
                        if dry:
                            log("   [dry] 第 %d 页 老片可更新 %d 部" % (page, len(upd_rows)))
                        else:
                            try:
                                _aff = _ct.merge_dups(upd_rows, local_tid)
                                st["total_updated"] = st.get("total_updated", 0) + len(_aff)
                                if _aff:
                                    _ct.ensure_bbblue(_aff)
                                log("   第 %d/%d 页 老片更新 %d/%d 部" %
                                    (page, pagecount, len(_aff), len(upd_rows)))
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
                                log("   第 %d/%d 页 入库 %d 部（本页候选 %d，累计 %d）" %
                                    (page, pagecount, n, len(cand), st["total_inserted"]))
                            except Exception as e:
                                log("   !! 入库失败 第 %d 页: %s" % (page, e))
                        page_buffer += 1

                page += 1
                pages_run += 1
                st["cursor"][key] = page
                save_state(st)

                if max_pages and pages_run >= max_pages:
                    log("   已达 --max-pages=%d 测试上限，停止（非完成状态）" % max_pages)
                    save_state(st)
                    stats(st)
                    return 0

                # 闸门检查
                if page_buffer >= CHECK_EVERY and not dry:
                    page_buffer = 0
                    cur = table_bytes()
                    delta = cur - st["base_bytes"]
                    if delta >= st["quota_bytes"]:
                        st["paused"] = True
                        st["pause_reason"] = "达到 10GB 配额（当前增量 %.2f GB）" % (
                            delta / 1024 ** 3)
                        save_state(st)
                        log("!! 触发闸门：%s，已暂停并记录断点" % st["pause_reason"])
                        stats(st)
                        return 0

                if pagecount and page > pagecount:
                    st["finished_types"].append(key)
                    st["cursor"].pop(key, None)
                    save_state(st)
                    log("   翻页结束（共 %d 页），该分类完成" % pagecount)
                    break

                time.sleep(PAGE_DELAY)

            if STOP["flag"]:
                break
        if STOP["flag"]:
            break

    # 收尾
    all_done = all(str(s) in st["finished_types"]
                   for _, ids in TYPE_PLAN for s in ids)
    if all_done:
        st["done"] = True
        st["cursor"] = {}
    save_state(st)

    if STOP["flag"]:
        log("已按请求中断，断点已保存，下次运行自动续采")
    elif all_done:
        log("全部目标分类采集完成")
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
