#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
今日更新采集器（多源合一）
================================
由 cron 全天每小时触发，采集各资源站“最近 N 小时更新”的视频，
并入库 / 更新老片新集数 / 补线路 / 同步 BB蓝光。复用正式采集器的入库、去重、线路规整逻辑。

用法:
  python3 collect_today.py --today         # 自动按“当前北京时间与今日00:00的小时差+1”作为 h（即今日更新）
  python3 collect_today.py --hours 24      # 显式指定最近 N 小时
  python3 collect_today.py --today --dry-run   # 只抓取不入库，验证链路
  python3 collect_today.py --today --stats      # 打印各源今日窗口命中量
覆盖源站: lz / yaya / bdzy / 360zy / ffzy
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
from datetime import datetime, timedelta

BASE_DIR = _cfg.BASE_DIR
LOG_FILE = os.path.join(BASE_DIR, "collect_today.log")
DOCKER_DB = _cfg.DOCKER_DB
DB_USER = _cfg.DB_USER
DB_PASS = _cfg.DB_PASS
DB_NAME = _cfg.DB_NAME
PAGE_DELAY = 0.30
MAX_RETRY = 3
MAX_TODAY_PAGES = 60          # 安全上限：防止 h 失效时无限翻页
MAX_RUN_SECONDS = 1800        # 单次最多运行 30 分钟
MIN_MEM_AVAILABLE_MB = 300    # 小内存服务器写入保护
START_TIME = time.time()
BBLUE = "bbblue"

UA = ("Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
      "(KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36")

# 各源站 API 与独立的采集日志表（不同源站的 src_id 可能冲突，需按源隔离）
SOURCES = [
    ("lz",    "https://cj.lziapi.com/api.php/provide/vod/",     "mac_today_log_lz"),
    ("yaya",  "https://cj.yayazy.net/api.php/provide/vod/",     "mac_today_log_yaya"),
    ("bdzy",  "https://api.apibdzy.com/api.php/provide/vod/",   "mac_today_log_bdzy"),
    ("360zy", "https://www.360zy.com/api.php/provide/vod/",     "mac_today_log_360zy"),
    ("ffzy",  "https://cj.ffzyapi.com/api.php/provide/vod/",    "mac_today_log_ffzy"),
]
MAIN_LOG_TABLES = {
    "lz": "mac_quantum_log", "yaya": "mac_yaya_log", "bdzy": "mac_bdzy_log",
    "360zy": "mac_360zy_log", "ffzy": "mac_ffzy_log",
}

# 源分类 -> 本站 type_id（与正式采集器一致）
TYPE_PLAN = [
    (20, [1, 6, 7, 8, 9, 10, 11, 12, 20, 45, 49]),
    (21, [2, 13, 14, 15, 16, 21, 22, 23, 24]),
    (22, [3, 25, 26, 27, 28]),
    (23, [4, 29, 30, 31, 32, 33]),
]
SKIP_TYPES = [34, 35, 36, 37, 38, 39, 40, 46, 52]   # 伦理片/电影解说/体育/短剧/AI漫剧
LOCAL_NAME = {20: "电影", 21: "连续剧", 22: "综艺", 23: "动漫"}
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

PLAYER_PRIORITY = {"lzm3u8": 800, "hnm3u8": 795, "yym3u8": 790, "no": 780}
_PLAYABLE_EXT = (".m3u8", ".mp4", ".mkv", ".flv", ".ts")

STOP = {"flag": False}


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
    if v is None:
        return "''"
    s = str(v)
    s = s.replace("\\", "\\\\").replace("'", "\\'")
    s = s.replace("\n", "\\n").replace("\r", "\\r").replace("\t", "\\t")
    s = s.replace("\x00", "").replace("\x1a", "")
    return "'" + s + "'"


def clean(s, limit=None):
    if s is None:
        return ""
    s = re.sub(r"[\u200b\u200c\u200d\ufeff\u00a0]", "", str(s)).strip()
    if limit and len(s) > limit:
        s = s[:limit]
    return s


def mysql(sql, timeout=600):
    cmd = ["sudo", "docker", "exec", "-i", DOCKER_DB,
           "mysql", "-u" + DB_USER, "-p" + DB_PASS,
           "--default-character-set=utf8mb4", "-N", "-B", DB_NAME]
    p = subprocess.run(cmd, input=sql.encode("utf-8"),
                       capture_output=True, timeout=timeout)
    if p.returncode != 0:
        err = p.stderr.decode("utf-8", "replace")
        hits = [l.strip() for l in err.splitlines() if "ERROR" in l.upper()]
        raise RuntimeError("MySQL错误: " + (hits[0] if hits else err[:400]))
    return p.stdout.decode("utf-8", "replace")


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


def mem_available_mb():
    try:
        with open("/proc/meminfo", "r", encoding="utf-8") as f:
            for line in f:
                if line.startswith("MemAvailable:"):
                    return int(line.split()[1]) // 1024
    except Exception:
        pass
    return 1024


def wait_for_memory():
    """低内存时暂停；持续不足则安全中止，保留下次增量重试。"""
    for attempt in range(30):
        avail = mem_available_mb()
        if avail >= MIN_MEM_AVAILABLE_MB:
            return True
        if attempt == 0 or attempt % 6 == 0:
            log("可用内存仅 %dMB，低于 %dMB，暂停写入等待" %
                (avail, MIN_MEM_AVAILABLE_MB))
        time.sleep(10)
    log("可用内存持续不足，本轮安全停止")
    return False


def hours_since_beijing_midnight():
    """当前北京时间与今日 00:00 相差的小时数（向上取整），用于 --today。"""
    bj = datetime.utcnow() + timedelta(hours=8)
    midnight = bj.replace(hour=0, minute=0, second=0, microsecond=0)
    secs = (bj - midnight).total_seconds()
    return max(1, int(secs // 3600) + (1 if secs % 3600 else 0))


# ---------------- 入库相关 ----------------
def ensure_log_table(log_table):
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
        ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='今日更新采集记录';" % log_table
    )


def existing_src(log_table, ids):
    if not ids:
        return set()
    sql = "SELECT src_id FROM `%s` WHERE src_id IN (%s);" % (
        log_table, ",".join(str(int(i)) for i in ids))
    out = mysql(sql)
    return {int(x) for x in out.split() if x.strip().isdigit()}


def existing_vod_map(key, today_table, ids):
    """源站 ID -> 本站 ID；优先使用精确映射，避免同名重复影片误更新。"""
    if not ids:
        return {}
    result = {}
    id_sql = ",".join(str(int(i)) for i in ids)
    for table in (MAIN_LOG_TABLES.get(key), today_table):
        if not table:
            continue
        try:
            out = mysql("SELECT src_id,vod_id FROM `%s` WHERE src_id IN (%s)" %
                        (table, id_sql))
        except Exception as e:
            log("读取源映射失败 %s: %s" % (table, e))
            continue
        for line in out.splitlines():
            p = line.split("\t")
            if len(p) >= 2 and p[0].isdigit() and p[1].isdigit() and int(p[1]) > 0:
                result[int(p[0])] = int(p[1])
    return result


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


def normalize_play(pf, pu, ps, pn):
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


def insert_rows(log_table, rows, meta, now):
    """批量插入，并写入采集日志表；返回 (first_id, 数量)"""
    if not rows:
        return (0, 0)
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
        return (0, 0)
    logs = []
    for i, r in enumerate(rows):
        sid, stid = meta[i]
        logs.append("(%d,%d,%d,%d,%s,%d)" % (
            sid, first_id + i, stid, r["type_id"], esc(r["vod_name"]), now))
    mysql("INSERT INTO `%s` (src_id,vod_id,src_type_id,local_type_id,vod_name,add_time) "
          "VALUES %s;" % (log_table, ",".join(logs)))
    return (first_id, len(rows))


def merge_dups(dup_rows, local_tid):
    """更新同名同分类影片：已有线路覆盖最新集数，新线路追加，其他线路保留。"""
    names = [r["vod_name"] for r in dup_rows]
    if not names:
        return []
    target_ids = sorted(set(int(r["_target_vod_id"]) for r in dup_rows
                            if int(r.get("_target_vod_id") or 0) > 0))
    where = "(type_id=%d AND vod_name IN (%s))" % (
        local_tid, ",".join(esc(n) for n in names))
    if target_ids:
        where = "(%s OR vod_id IN (%s))" % (
            where, ",".join(str(i) for i in target_ids))
    sql = ("SELECT CONCAT_WS(0x1f, vod_id, vod_name, vod_year, vod_play_from, "
           "vod_play_url, vod_play_server, vod_play_note, COALESCE(vod_time,0)) "
           "FROM mac_vod WHERE %s;" % where)
    out = mysql(sql)
    exist, exist_by_id = {}, {}
    for line in out.splitlines():
        p = line.split("\x1f")
        if len(p) < 8:
            continue
        item = ((p[2] or "").strip(), p[0], p[3], p[4], p[5], p[6], p[7])
        exist.setdefault(p[1], []).append(item)
        exist_by_id[p[0]] = item
    ups, affected = [], []
    for r in dup_rows:
        lst = exist.get(r["vod_name"]) or []
        sy = clean(r.get("vod_year"))
        target_id = int(r.get("_target_vod_id") or 0)
        hit = exist_by_id.get(str(target_id)) if target_id else None
        if target_id and hit is None:
            # 有精确映射但目标不存在时绝不退化为同名猜测。
            continue
        if hit is None:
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
        r["_resolved_vod_id"] = int(hit[1])
        _yr, vid, v_from, v_url, v_srv, v_note, old_time = hit
        f_list = (v_from or "").split("$$$")
        u_list = (v_url or "").split("$$$")
        s_list = (v_srv or "").split("$$$")
        n_list = (v_note or "").split("$$$")
        if len(f_list) == 1 and f_list[0] == "":
            f_list = []
        base = len(f_list)
        u_list = u_list[:base] + [""] * max(0, base - len(u_list))
        s_list = s_list[:base] + ["no"] * max(0, base - len(s_list))
        n_list = n_list[:base] + [""] * max(0, base - len(n_list))
        s_from = (r["vod_play_from"] or "").split("$$$")
        s_url = (r["vod_play_url"] or "").split("$$$")
        s_srv = (r["vod_play_server"] or "").split("$$$")
        s_note = (r["vod_play_note"] or "").split("$$$")
        changed = False
        for k, fk in enumerate(s_from):
            if not fk:
                continue
            new_url = s_url[k] if k < len(s_url) else ""
            new_srv = s_srv[k] if (k < len(s_srv) and s_srv[k]) else "no"
            new_note = s_note[k] if k < len(s_note) else ""
            if fk in f_list:
                idx = f_list.index(fk)
                if (u_list[idx], s_list[idx], n_list[idx]) != (new_url, new_srv, new_note):
                    u_list[idx], s_list[idx], n_list[idx] = new_url, new_srv, new_note
                    changed = True
            else:
                f_list.append(fk)
                u_list.append(new_url)
                s_list.append(new_srv)
                n_list.append(new_note)
                changed = True
        if changed:
            f_list, u_list, s_list, n_list = normalize_play(
                "$$$".join(f_list), "$$$".join(u_list),
                "$$$".join(s_list), "$$$".join(n_list))
        try:
            source_is_newer = int(r.get("vod_time") or 0) > int(old_time or 0)
        except Exception:
            source_is_newer = True
        meta_sql = ""
        if source_is_newer:
            meta_sql = (", vod_remarks=%s, vod_serial=%s, vod_total=%d, "
                        "vod_isend=%d, vod_state=%s, vod_time=%d, vod_publish_time=%d" % (
                            esc(r.get("vod_remarks")), esc(r.get("vod_serial")),
                            int(r.get("vod_total") or 0), int(r.get("vod_isend") or 0),
                            esc(r.get("vod_state")), int(r.get("vod_time") or now_ts()),
                            int(r.get("vod_time") or now_ts())))
        if not changed and not meta_sql:
            continue
        ups.append("UPDATE mac_vod SET vod_play_from=%s, vod_play_url=%s, "
                   "vod_play_server=%s, vod_play_note=%s, vod_time_make=%d%s "
                   "WHERE vod_id=%s;" % (
                       esc("$$$".join(f_list)), esc("$$$".join(u_list)),
                       esc("$$$".join(s_list)), esc("$$$".join(n_list)), now_ts(),
                       meta_sql, vid))
        affected.append(int(vid))
    if ups:
        mysql("\n".join(ups))
    return affected


def ensure_bbblue(vod_ids):
    """新增或同步 BB蓝光线路，使其跟随主线路最新集数。"""
    if not vod_ids:
        return 0
    ids = sorted(set(int(i) for i in vod_ids))
    rows = mysql("SELECT vod_id,vod_play_from,vod_play_url,vod_play_server,vod_play_note "
                 "FROM mac_vod WHERE vod_id IN (%s)" % ",".join(str(i) for i in ids)).splitlines()
    batch = []
    for line in rows:
        parts = line.split("\t")
        if len(parts) < 3:
            continue
        vid = parts[0].strip()
        pf, pu = parts[1], parts[2]
        psrv = parts[3] if len(parts) > 3 else ""
        pnote = parts[4] if len(parts) > 4 else ""
        fl = pf.split("$$$") if pf else []
        ul = pu.split("$$$") if pu else []
        sl = psrv.split("$$$") if psrv else []
        nl = pnote.split("$$$") if pnote else []
        base = len(fl)
        ul = ul[:base] + [""] * max(0, base - len(ul))
        sl = sl[:base] + ["no"] * max(0, base - len(sl))
        nl = nl[:base] + [""] * max(0, base - len(nl))
        main_idx = -1
        for i, u in enumerate(ul):
            if i < len(fl) and fl[i] and fl[i] != BBLUE and (u or "").strip():
                main_idx = i
                break
        if main_idx < 0:
            continue
        main_url = ul[main_idx] or ""
        main_srv = sl[main_idx] if main_idx < len(sl) else "no"
        main_note = nl[main_idx] if main_idx < len(nl) else ""
        if BBLUE in fl:
            idx = fl.index(BBLUE)
            if (ul[idx], sl[idx], nl[idx]) == (main_url, main_srv, main_note):
                continue
            ul[idx], sl[idx], nl[idx] = main_url, main_srv, main_note
        else:
            fl.append(BBLUE)
            ul.append(main_url)
            sl.append(main_srv)
            nl.append(main_note)
        batch.append((vid, "$$$".join(fl), "$$$".join(ul),
                      "$$$".join(sl), "$$$".join(nl)))
    if batch:
        sql = []
        for vid, nf, nu, ns, nn in batch:
            sql.append("UPDATE mac_vod SET vod_play_from=%s,vod_play_url=%s,"
                       "vod_play_server=%s,vod_play_note=%s WHERE vod_id=%s;"
                       % (esc(nf), esc(nu), esc(ns), esc(nn), vid))
        mysql("\n".join(sql))
    return len(batch)


# ---------------- 单源今日更新 ----------------
def run_source(key, api, log_table, hours, dry):
    def fetch(page):
        url = "%s?ac=videolist&h=%d&pg=%d" % (api, hours, page)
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
        raise RuntimeError("抓取失败 pg=%s : %s" % (page, last))

    ensure_log_table(log_table)
    log("[%s] 今日更新：最近 %d 小时" % (key, hours))
    page = 1
    touched = []
    inserted_total = 0
    merged_total = 0
    while True:
        if STOP["flag"]:
            log("[%s] 收到退出信号，结束" % key)
            break
        if time.time() - START_TIME > MAX_RUN_SECONDS:
            STOP["flag"] = True
            log("[%s] 已达 30 分钟运行上限，安全停止" % key)
            break
        if not wait_for_memory():
            STOP["flag"] = True
            break
        if page > MAX_TODAY_PAGES:
            log("[%s] 已达安全上限 %d 页，停止" % (key, MAX_TODAY_PAGES))
            break
        try:
            data = fetch(page)
        except Exception as e:
            log("[%s] !! %s，今日更新中断" % (key, e))
            break

        lst = data.get("list") or []
        pagecount = int(data.get("pagecount") or 0)
        if not lst:
            log("[%s] 第 %d 页无数据，结束（共 %d 页）" % (key, page, pagecount))
            break

        buckets = {}
        for it in lst:
            sid = it.get("vod_id")
            stid = it.get("type_id")
            if not sid or not stid:
                continue
            lt = SRC_TO_LOCAL.get(int(stid))
            if lt is None:
                continue
            if int(stid) in SKIP_TYPES:
                continue
            nm = clean(it.get("vod_name"))
            if not nm:
                continue
            buckets.setdefault(lt, []).append((it, int(sid), int(stid)))

        now = now_ts()
        for local_tid, items in buckets.items():
            cand, meta = [], []
            for it, sid, stid in items:
                cand.append(it)
                meta.append((sid, stid))

            src_map = existing_vod_map(key, log_table, [m[0] for m in meta])
            rows_tmp = [build_row(it, local_tid, now) for it in cand]
            names = [r["vod_name"] for r in rows_tmp]
            have_name = existing_names(names)

            pick_rows, pick_meta, dup_rows = [], [], []
            for i, r in enumerate(rows_tmp):
                sid, stid = meta[i]
                r["_src_id"], r["_src_type_id"] = sid, stid
                if sid in src_map:
                    r["_target_vod_id"] = src_map[sid]
                    dup_rows.append(r)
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
                    aff = merge_dups(dup_rows, local_tid)
                    merged_total += len(aff)
                    touched.extend(aff)
                    resolved = [r for r in dup_rows if int(r.get("_resolved_vod_id") or 0) > 0]
                    if resolved:
                        vals = ["(%d,%d,%d,%d,%s,%d)" % (
                            int(r["_src_id"]), int(r["_resolved_vod_id"]),
                            int(r["_src_type_id"]), local_tid, esc(r["vod_name"]), now)
                            for r in resolved]
                        mysql("INSERT IGNORE INTO `%s` (src_id,vod_id,src_type_id,"
                              "local_type_id,vod_name,add_time) VALUES %s;" %
                              (log_table, ",".join(vals)))
                except Exception as e:
                    log("[%s] !! 合并线路失败 第%d页: %s" % (key, page, e))

            if pick_rows:
                if dry:
                    log("[%s] [dry] 第%d页 本站%d 可入库 %d 部" %
                        (key, page, local_tid, len(pick_rows)))
                else:
                    try:
                        first_id, n = insert_rows(log_table, pick_rows, pick_meta, now)
                        inserted_total += n
                        if first_id:
                            touched.extend(range(first_id, first_id + n))
                        log("[%s] 第%d/%d页 本站%d 入库 %d 部" %
                            (key, page, pagecount, local_tid, n))
                    except Exception as e:
                        log("[%s] !! 入库失败 第%d页: %s" % (key, page, e))

        page += 1
        if pagecount and page > pagecount:
            log("[%s] 翻页结束（共%d页）" % (key, pagecount))
            break
        time.sleep(PAGE_DELAY)

    if not dry and touched:
        try:
            nb = ensure_bbblue(touched)
            if nb:
                log("[%s] 今日新增/更新 %d 部，新增/同步 BB蓝光 %d 部" %
                    (key, len(touched), nb))
        except Exception as e:
            log("[%s] !! BB蓝光同步失败: %s" % (key, e))
    log("[%s] 完成：入库 %d / 更新 %d" % (key, inserted_total, merged_total))


# ---------------- 主流程 ----------------
def on_signal(signum, frame):
    STOP["flag"] = True
    log("收到退出信号，完成后将保存退出")


def fetch_stats(api, hours):
    url = "%s?ac=videolist&h=%d&pg=1" % (api, hours)
    req = urllib.request.Request(url, headers={"User-Agent": UA})
    with urllib.request.urlopen(req, timeout=45) as r:
        d = json.loads(r.read().decode("utf-8", "replace"))
    return (int(d.get("total") or 0), int(d.get("pagecount") or 0))


def main():
    dry = "--dry-run" in sys.argv
    hours = 0
    if "--today" in sys.argv:
        hours = hours_since_beijing_midnight() + 1
    for i, a in enumerate(sys.argv):
        if a == "--hours" and i + 1 < len(sys.argv):
            try:
                hours = int(sys.argv[i + 1])
            except Exception:
                pass
    if hours <= 0:
        hours = 24   # 兜底：未显式指定则取最近24小时

    # --only 360zy[,dytt]  只跑指定源（2026-11-06 线路精简后 run_today_all 只保留 360zy）
    only = None
    for i, a in enumerate(sys.argv):
        if a == "--only" and i + 1 < len(sys.argv):
            only = set(x.strip() for x in sys.argv[i + 1].split(",") if x.strip())

    if "--stats" in sys.argv:
        for key, api, log_table in SOURCES:
            if only and key not in only:
                continue
            try:
                tot, pc = fetch_stats(api, hours)
                log("[%s] h=%d 命中 %d 部（共%d页）" % (key, hours, tot, pc))
            except Exception as e:
                log("[%s] stats 失败: %s" % (key, e))
        return 0

    signal.signal(signal.SIGTERM, on_signal)
    signal.signal(signal.SIGINT, on_signal)

    log("=" * 62)
    log("今日更新采集启动%s（h=%d）" % (" (DRY-RUN 不入库)" if dry else "", hours))
    for key, api, log_table in SOURCES:
        if only and key not in only:
            continue
        if STOP["flag"]:
            break
        try:
            run_source(key, api, log_table, hours, dry)
        except Exception as e:
            log("[%s] FATAL: %s" % (key, e))
            import traceback
            log(traceback.format_exc()[:1200])
    log("=" * 62)
    log("今日更新采集全部结束")
    return 0


if __name__ == "__main__":
    try:
        sys.exit(main())
    except Exception as e:
        log("FATAL: %s" % e)
        import traceback
        log(traceback.format_exc()[:1500])
        sys.exit(1)
