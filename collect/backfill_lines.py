#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
backfill_lines.py —— 四源全量并线补全（方案 A）
============================================================
背景
  mac_vod 现有 161,732 部影片主要来自电影天堂（dyttm3u8 覆盖 82.7%），
  青木蓝光 xiguam3u8 仅 8,695 部、自营资源 bfzym3u8 仅 897 部。
  两个自写采集器「全量翻页」从未跑完（西瓜并线批超时丢弃、暴风断在 recent:201），
  且按片名去重而非源 ID 对齐，导致重复片（99530 / 318501）集数永不更新。

做法（单次流式翻页，不落大中间表）
  1. 一次性把 mac_vod 的轻量列（vod_id / vod_name / type_id / vod_year）
     载入内存，按「去空格片名 + 分类 + 年份」建索引；仅几十 MB。
  2. 逐源分页拉 ?ac=detail&pg=N，每页 20 条：
       - 只取该源对应的保留线路段（xiguam3u8 / bfzym3u8 / dyttm3u8 / 360zy），
         丢弃网页地址段与所有已停用线路。
       - 目标影片 = 日志表已有 src_id→vod_id 映射 ∪ 归一化片名匹配（含重复片，≤3 条）。
       - 缺映射的按 src_id 写回日志表（INSERT IGNORE），供后续增量按源 ID 精确更新。
  3. 并线只改 4 个字段（vod_play_from / url / server / note），其余列不动；
     已有该线路且源站集数不少于本地时才覆盖 url/集数；缺线路则追加到末尾
     （不改变既有 sid 顺序，避免默认播放源漂移）。
  4. 每批 ≤20 行、按 SQL 体积再切分、批间 sleep、内存守卫、nice/ionice、flock、
     单次时长上限；每次变更前把「被改动那一段」的旧值写进 mac_line_backfill_log。

安全
  - MyISAM 大表禁止整表 UPDATE；本脚本每次只按 vod_id 更新少量行。
  - 全量回滚可 join 既有备份表 mac_vod_old_20261106（按 vod_id 还原 4 字段）。
  - 断点 backfill_lines_state.json 按源记录 pg / done，可跨多个夜间窗口续跑。
  - 全量跑完后自动退化为「尾部翻页」模式（每源只重扫最新 --tail-pages 页）。

用法
  python3 backfill_lines.py --dry-run --limit 200        # 只算不写，打印样例
  python3 backfill_lines.py --sources xgzy,bfzy --max-minutes 90
  python3 backfill_lines.py --stats
  python3 backfill_lines.py --reset-source xgzy
"""
import dd_config as _cfg
import os
import sys
import json
import time
import re
import signal
import fcntl
import subprocess
import urllib.request
import urllib.error
from datetime import datetime

BASE_DIR = _cfg.BASE_DIR
sys.path.insert(0, BASE_DIR)

STATE_FILE = os.path.join(BASE_DIR, "backfill_lines_state.json")
LOG_FILE = os.path.join(BASE_DIR, "backfill_lines.log")
LOCK_FILE = "/tmp/backfill_lines.lock"

DOCKER_DB = _cfg.DOCKER_DB
DB_USER = _cfg.DB_USER
DB_PASS = _cfg.DB_PASS
DB_NAME = _cfg.DB_NAME
MEM_FLOOR_MB = 300
PAGE_DELAY = 0.22
MAX_RETRY = 3
HTTP_TIMEOUT = 40
BATCH_MERGE = 20            # 每批最多 20 行 UPDATE
MAX_SQL_BYTES = 220000      # 单条 mysql 调用的 SQL 体积上限
BATCH_LOG = 200
KEEP_LINES = {"xiguam3u8", "bfzym3u8", "dyttm3u8", "360zy"}
PLAYABLE = (".m3u8", ".mp4", ".mkv", ".flv", ".ts")
UA = ("Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
      "(KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36")

# 复用已验证的采集器配置，避免分类映射漂移
import collect_xgzy as _xg
import collect_bfzy as _bf
import collect_newlines as _nl
import collect_today as _ct


def _plan_map(plan, skip):
    m = {}
    for lt, ids in plan:
        for s in ids:
            m[int(s)] = int(lt)
    for s in skip:
        m[int(s)] = None
    return m


SOURCES = {
    "xgzy": {
        "api": _xg.API, "fallback": getattr(_xg, "API_FALLBACK", None),
        "log_table": _xg.LOG_TABLE, "keep": "xiguam3u8", "s2l": _xg.SRC_TO_LOCAL,
    },
    "bfzy": {
        "api": _bf.API, "fallback": None,
        "log_table": _bf.LOG_TABLE, "keep": "bfzym3u8", "s2l": _bf.SRC_TO_LOCAL,
    },
    "dytt": {
        "api": _nl.CFG["dytt"]["api"], "fallback": None,
        "log_table": _nl.CFG["dytt"]["log_table"], "keep": "dyttm3u8",
        "s2l": _plan_map(_nl.CFG["dytt"]["type_plan"], _nl.CFG["dytt"]["skip"]),
    },
    "360zy": {
        "api": dict((k, a) for k, a, t in _ct.SOURCES)["360zy"], "fallback": None,
        "log_table": "mac_360zy_log", "keep": "360zy", "s2l": _ct.SRC_TO_LOCAL,
    },
}
DEFAULT_ORDER = ["xgzy", "bfzy", "dytt", "360zy"]

STOP = {"flag": False}


# ---------------- 基础工具 ----------------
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


def mysql(sql, timeout=120):
    cmd = ["sudo", "docker", "exec", "-i", DOCKER_DB, "mysql",
           "-u" + DB_USER, "-p" + DB_PASS,
           "--default-character-set=utf8mb4", "-N", "-B", DB_NAME]
    p = subprocess.run(cmd, input=sql.encode("utf-8"),
                       capture_output=True, timeout=timeout)
    if p.returncode != 0:
        err = p.stderr.decode("utf-8", "replace")
        hits = [l.strip() for l in err.splitlines() if "ERROR" in l.upper()]
        raise RuntimeError("MySQL: " + (hits[0] if hits else err[:300]))
    return p.stdout.decode("utf-8", "replace")


_BATCH_ESC = {"n": "\n", "t": "\t", "r": "\r", "0": "\x00",
              "\\": "\\", "Z": "\x1a"}


def unesc_batch(s):
    """还原 mysql -B 对字段值做的转义（\\n \\t \\r \\\\ \\0 \\Z）。
    播放地址里可能含反斜杠，不还原会在写回时把地址改坏。"""
    if "\\" not in s:
        return s
    out, i = [], 0
    while i < len(s):
        if s[i] == "\\" and i + 1 < len(s) and s[i + 1] in _BATCH_ESC:
            out.append(_BATCH_ESC[s[i + 1]])
            i += 2
        else:
            out.append(s[i])
            i += 1
    return "".join(out)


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
    waited = 0
    while mem_available_mb() < MEM_FLOOR_MB:
        if waited == 0:
            log("!! 可用内存 %dMB < %dMB，暂停等待…" % (mem_available_mb(), MEM_FLOOR_MB))
        time.sleep(20)
        waited += 20
        if waited >= 600:
            log("!! 等待超时，保存断点后退出")
            return False
    if waited:
        log("   内存恢复 %dMB，继续" % mem_available_mb())
    return True


def norm_name(s):
    if s is None:
        return ""
    s = re.sub(r"[\u200b\u200c\u200d\ufeff\u00a0\u3000\s]", "", str(s))
    return s.strip()


def now_ts():
    return int(time.time())


def on_signal(signum, frame):
    STOP["flag"] = True
    log("收到退出信号，完成当前页后保存断点退出")


# ---------------- 状态 ----------------
def default_state():
    return {"sources": {}, "totals": {}, "last_update": "", "version": 1}


def load_state():
    try:
        with open(STATE_FILE, "r", encoding="utf-8") as f:
            st = json.load(f)
        if not isinstance(st.get("sources"), dict):
            st["sources"] = {}
        return st
    except Exception:
        return default_state()


def save_state(st):
    st["last_update"] = datetime.now().strftime("%Y-%m-%d %H:%M:%S")
    tmp = STATE_FILE + ".tmp"
    with open(tmp, "w", encoding="utf-8") as f:
        json.dump(st, f, ensure_ascii=False, indent=2)
    os.replace(tmp, STATE_FILE)


# ---------------- 本地索引 ----------------
def build_index():
    """只取轻量列，内存约几十 MB；不碰 MEDIUMTEXT。"""
    log("载入 mac_vod 轻量索引…")
    sql = ("SELECT CONCAT_WS(0x1f, vod_id, "
           "REPLACE(REPLACE(REPLACE(REPLACE(vod_name, 0x09, ''), 0x0a, ''), 0x0d, ''), 0x1f, ''), "
           "type_id, IFNULL(vod_year,'')) FROM mac_vod;")
    out = mysql(sql, timeout=300)
    exact, by_name = {}, {}
    n = 0
    for line in out.split("\n"):
        p = line.split("\x1f")
        if len(p) < 4:
            continue
        try:
            vid = int(p[0])
        except ValueError:
            continue
        name = norm_name(unesc_batch(p[1]))
        if not name:
            continue
        tid = p[2].strip()
        yr = (p[3] or "").strip()
        exact.setdefault((name, tid, yr), []).append(vid)
        by_name.setdefault(name, []).append((vid, tid, yr))
        n += 1
    log("索引完成：%d 行 / %d 个精确键 / %d 个片名键" % (n, len(exact), len(by_name)))
    return exact, by_name


def match_targets(it, s2l, exact, by_name, log_map):
    """返回目标 vod_id 列表（≤3），并把归一化键返回供日志使用。"""
    name = norm_name(it.get("vod_name"))
    if not name:
        return []
    try:
        stid = int(it.get("type_id") or 0)
    except (TypeError, ValueError):
        stid = 0
    lt = s2l.get(stid, "__missing__")
    if lt == "__missing__" or lt is None:
        return []                       # 源分类未配置 / 按设计跳过
    tid = str(lt)
    yr = str(it.get("vod_year") or "").strip()
    found = []

    # 1) 日志表的 src_id → vod_id（最精确）
    try:
        sid = int(it.get("vod_id") or 0)
    except (TypeError, ValueError):
        sid = 0
    if sid and log_map.get(sid):
        found.append(int(log_map[sid]))

    # 2) 精确：片名 + 分类 + 年份（含重复片，全部并线）
    for v in exact.get((name, tid, yr), []):
        if v not in found:
            found.append(v)

    # 3) 回退：片名 + 分类（年份缺失/不一致），仅在候选唯一或年份都为空时采用
    if len(found) < 3:
        pool = [(v, y) for (v, t, y) in by_name.get(name, []) if t == tid]
        if pool and (len(pool) == 1 or all(not y for v, y in pool)):
            for v, y in pool:
                if v not in found and len(found) < 3:
                    found.append(v)

    # 4) 最后回退：仅片名唯一
    if not found:
        pool = by_name.get(name, [])
        if len(pool) == 1:
            found.append(pool[0][0])
    return found[:3]


# ---------------- 源站 ----------------
def fetch(api, fallback, page, tail_mode=False):
    bases = [api] + ([fallback] if fallback else [])
    last = None
    for base in bases:
        url = "%s?ac=detail&pg=%d" % (base, page)
        for attempt in range(1, MAX_RETRY + 1):
            try:
                req = urllib.request.Request(url, headers={
                    "User-Agent": UA, "Accept": "application/json, text/plain, */*"})
                with urllib.request.urlopen(req, timeout=HTTP_TIMEOUT) as r:
                    body = r.read().decode("utf-8", "replace")
                return json.loads(body)
            except Exception as e:
                last = e
                if attempt < MAX_RETRY:
                    time.sleep(1.2 * attempt)
        if fallback:
            log("   !! 主域名失败，切换备用域名")
    raise RuntimeError("抓取失败 pg=%d : %s" % (page, last))


def extract_seg(it, keep):
    """只保留该源对应的那一段保留线路；返回 (url, server, note) 或 None。"""
    fl = (it.get("vod_play_from") or "").split("$$$")
    ul = (it.get("vod_play_url") or "").split("$$$")
    sl = (it.get("vod_play_server") or "").split("$$$")
    nl = (it.get("vod_play_note") or "").split("$$$")
    if keep not in fl:
        return None
    i = fl.index(keep)
    u = ul[i] if i < len(ul) else ""
    if not u:
        return None
    first = u.split("#")[0] if u else ""
    url = first.partition("$")[2].strip().lower()
    if not any(x in url for x in PLAYABLE):
        return None
    srv = sl[i] if (i < len(sl) and sl[i]) else "no"
    note = nl[i] if i < len(nl) else ""
    return u, srv, note


def load_log_map(table):
    try:
        out = mysql("SELECT src_id,vod_id FROM `%s`;" % table, timeout=180)
    except Exception as e:
        log("   !! 读日志表 %s 失败：%s" % (table, e))
        return {}
    m = {}
    for line in out.split("\n"):
        p = line.split("\t")
        if len(p) >= 2 and p[0].strip().isdigit() and p[1].strip().isdigit():
            m[int(p[0])] = int(p[1])
    return m


# ---------------- 并线 ----------------
def ensure_tables():
    mysql(
        "CREATE TABLE IF NOT EXISTS `mac_line_backfill_log` ("
        " `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,"
        " `batch_id` VARCHAR(32) NOT NULL DEFAULT '',"
        " `vod_id` INT UNSIGNED NOT NULL DEFAULT 0,"
        " `src` VARCHAR(16) NOT NULL DEFAULT '',"
        " `src_id` INT UNSIGNED NOT NULL DEFAULT 0,"
        " `line` VARCHAR(32) NOT NULL DEFAULT '',"
        " `action` VARCHAR(12) NOT NULL DEFAULT '',"
        " `old_seg_url` MEDIUMTEXT,"
        " `old_seg_server` VARCHAR(64) NOT NULL DEFAULT '',"
        " `old_seg_note` TEXT,"
        " `add_time` INT UNSIGNED NOT NULL DEFAULT 0,"
        " PRIMARY KEY (`id`), KEY `batch_id` (`batch_id`), KEY `vod_id` (`vod_id`),"
        " KEY `src_line` (`src`,`line`)"
        ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='四源并线变更日志（按段可回滚）';"
    )


def merge_row(cur, keep, u, srv, note):
    """cur = (from,url,server,note) 字符串；返回 (新四字段, action, old_seg) 或 (None, 原因, None)"""
    f0, u0, s0, n0 = cur
    fl = (f0 or "").split("$$$")
    ul = (u0 or "").split("$$$")
    sl = (s0 or "").split("$$$")
    nl = (n0 or "").split("$$$")
    if len(fl) == 1 and not fl[0]:
        fl, ul, sl, nl = [], [], [], []
    else:
        base = len(fl)
        ul = (ul + [""] * base)[:base]
        sl = (sl + ["no"] * base)[:base]
        nl = (nl + [""] * base)[:base]
    if keep in fl:
        i = fl.index(keep)
        old_c = (ul[i].count("#") + 1) if ul[i] else 0
        new_c = u.count("#") + 1
        if new_c < old_c:
            return None, "skip_less_episodes", None
        if ul[i] == u and sl[i] == srv and nl[i] == note:
            return None, "skip_same", None
        old_seg = (ul[i], sl[i], nl[i])
        ul[i], sl[i], nl[i] = u, srv, note
        action = "replace"
    else:
        old_seg = ("", "", "")
        fl.append(keep)
        ul.append(u)
        sl.append(srv)
        nl.append(note)
        action = "add"
    return ("$$$".join(fl), "$$$".join(ul), "$$$".join(sl), "$$$".join(nl)), action, old_seg


def flush_merges(pending, dry, batch_id, stats, samples, sample_cap):
    """pending: [(vod_id, src, src_id, keep, u, srv, note)]"""
    if not pending:
        return
    if not wait_for_memory():
        raise RuntimeError("MEMORY_LOW")
    ids = sorted({int(p[0]) for p in pending})
    sql = ("SELECT CONCAT_WS(0x1f, vod_id, "
           "IFNULL(vod_play_from,''), IFNULL(vod_play_url,''), "
           "IFNULL(vod_play_server,''), IFNULL(vod_play_note,'')) "
           "FROM mac_vod WHERE vod_id IN (%s);" % ",".join(str(i) for i in ids))
    out = mysql(sql, timeout=180)
    cur = {}
    for line in out.split("\n"):
        p = line.split("\x1f")
        if len(p) < 5:
            continue
        try:
            vid = int(p[0])
        except ValueError:
            continue
        cur[vid] = (unesc_batch(p[1]), unesc_batch(p[2]),
                    unesc_batch(p[3]), unesc_batch(p[4]))

    ups, logs, chunk_bytes = [], [], 0
    for vid, src, src_id, keep, u, srv, note in pending:
        if vid not in cur:
            stats["gone"] = stats.get("gone", 0) + 1
            continue
        new, action, old_seg = merge_row(cur[vid], keep, u, srv, note)
        if new is None:
            stats[action] = stats.get(action, 0) + 1
            continue
        cur[vid] = new
        st = ("UPDATE mac_vod SET vod_play_from=%s, vod_play_url=%s, "
              "vod_play_server=%s, vod_play_note=%s WHERE vod_id=%d;" % (
                  esc(new[0]), esc(new[1]), esc(new[2]), esc(new[3]), vid))
        lg = ("(%s,%d,%s,%d,%s,%s,%s,%s,%s,%d)" % (
            esc(batch_id), vid, esc(src), src_id, esc(keep), esc(action),
            esc(old_seg[0]), esc(old_seg[1]), esc(old_seg[2]), now_ts()))
        stats[action] = stats.get(action, 0) + 1
        if len(samples) < sample_cap:
            samples.append({"vod_id": vid, "src": src, "src_id": src_id,
                            "line": keep, "action": action,
                            "episodes": u.count("#") + 1})
        if dry:
            continue
        if ups and chunk_bytes + len(st.encode("utf-8")) > MAX_SQL_BYTES:
            mysql("\n".join(ups) + "\nINSERT INTO mac_line_backfill_log "
                  "(batch_id,vod_id,src,src_id,line,action,old_seg_url,old_seg_server,old_seg_note,add_time) "
                  "VALUES " + ",".join(logs) + ";", timeout=150)
            ups, logs, chunk_bytes = [], [], 0
            time.sleep(0.12)
        ups.append(st)
        logs.append(lg)
        chunk_bytes += len(st.encode("utf-8")) + len(lg.encode("utf-8"))
    if ups and not dry:
        mysql("\n".join(ups) + "\nINSERT INTO mac_line_backfill_log "
              "(batch_id,vod_id,src,src_id,line,action,old_seg_url,old_seg_server,old_seg_note,add_time) "
              "VALUES " + ",".join(logs) + ";", timeout=150)
    pending.clear()


def flush_logmap(pending, table, dry, stats):
    """pending: [(src_id, vod_id, src_type_id, local_type_id, vod_name)]"""
    if not pending:
        return
    if dry:
        stats["logmap"] = stats.get("logmap", 0) + len(pending)
        pending.clear()
        return
    if not wait_for_memory():
        raise RuntimeError("MEMORY_LOW")
    vals = ["(%d,%d,%d,%d,%s,%d)" % (
        sid, vid, stid, ltid, esc(name), now_ts())
        for sid, vid, stid, ltid, name in pending]
    mysql("INSERT IGNORE INTO `%s` "
          "(src_id,vod_id,src_type_id,local_type_id,vod_name,add_time) VALUES %s;"
          % (table, ",".join(vals)), timeout=150)
    stats["logmap"] = stats.get("logmap", 0) + len(vals)
    pending.clear()


# ---------------- 主流程 ----------------
def arg(name, default=None, cast=str):
    if name in sys.argv and sys.argv.index(name) + 1 < len(sys.argv):
        try:
            return cast(sys.argv[sys.argv.index(name) + 1])
        except Exception:
            return default
    return default


def main():
    dry = "--dry-run" in sys.argv
    limit = arg("--limit", 0, int)
    max_minutes = arg("--max-minutes", 100, int)
    max_pages = arg("--max-pages", 0, int)
    tail_pages = arg("--tail-pages", 40, int)
    sample_cap = arg("--samples", 20, int)
    sources = [s.strip() for s in str(arg("--sources", ",".join(DEFAULT_ORDER))).split(",") if s.strip()]
    for s in sources:
        if s not in SOURCES:
            log("未知源：%s（可用 %s）" % (s, ",".join(DEFAULT_ORDER)))
            return 1

    st = load_state()
    if "--stats" in sys.argv:
        print(json.dumps(st, ensure_ascii=False, indent=2))
        return 0
    rs = arg("--reset-source", "")
    if rs:
        st["sources"].pop(rs, None)
        save_state(st)
        log("已重置 %s 断点" % rs)
        return 0

    signal.signal(signal.SIGTERM, on_signal)
    signal.signal(signal.SIGINT, on_signal)

    # 非阻塞全局锁，避免与夜间编排/人工执行并发
    lk = open(LOCK_FILE, "w")
    try:
        fcntl.flock(lk, fcntl.LOCK_EX | fcntl.LOCK_NB)
    except IOError:
        log("已有 backfill_lines 实例在运行，本轮跳过")
        return 0

    if not dry:
        ensure_tables()
    exact, by_name = build_index()

    start = time.time()
    batch_id = datetime.now().strftime("%Y%m%d_%H%M%S")
    stats = {"scanned": 0, "no_line": 0, "no_match": 0, "add": 0, "replace": 0,
             "skip_same": 0, "skip_less_episodes": 0, "gone": 0, "logmap": 0, "pages": 0}
    samples = []

    log("=" * 62)
    log("四源全量并线启动%s | 源=%s | 时长上限=%d分钟 | 尾部页=%d" % (
        " (DRY-RUN 只算不写)" if dry else "", ",".join(sources), max_minutes, tail_pages))

    try:
        for src in sources:
            if STOP["flag"] or (time.time() - start) > max_minutes * 60:
                break
            cfg = SOURCES[src]
            ss = st["sources"].get(src, {})
            is_tail = bool(ss.get("done"))
            pg = 1 if is_tail else int(ss.get("pg", 1))
            page_cap = (tail_pages if is_tail else (max_pages or 0))
            log("--- [%s] %s模式 从第 %d 页开始（线路 %s）---" % (
                src, "尾部" if is_tail else "全量", pg, cfg["keep"]))
            log_map = load_log_map(cfg["log_table"])
            log("    日志表 %s 已有映射 %d 条" % (cfg["log_table"], len(log_map)))
            pending_merge, pending_log = [], []
            pagecount = 0
            page_done = 0
            while True:
                if STOP["flag"] or (time.time() - start) > max_minutes * 60:
                    break
                if limit and stats["scanned"] >= limit:
                    log("    达到 --limit %d，停止" % limit)
                    break
                if page_cap and page_done >= page_cap:
                    break
                try:
                    data = fetch(cfg["api"], cfg["fallback"], pg)
                except Exception as e:
                    log("    !! 第 %d 页抓取失败：%s（保存断点退出本源）" % (pg, e))
                    break
                items = data.get("list") or []
                try:
                    pagecount = int(data.get("pagecount") or 0)
                except (TypeError, ValueError):
                    pagecount = 0
                if not items:
                    if not is_tail:
                        ss["done"] = True
                    break
                for it in items:
                    if limit and stats["scanned"] >= limit:
                        break
                    stats["scanned"] += 1
                    try:
                        stid = int(it.get("type_id") or 0)
                    except (TypeError, ValueError):
                        stid = 0
                    lt = cfg["s2l"].get(stid, "__missing__")
                    if lt == "__missing__" or lt is None:
                        continue
                    seg = extract_seg(it, cfg["keep"])
                    if seg is None:
                        stats["no_line"] += 1
                        continue
                    targets = match_targets(it, cfg["s2l"], exact, by_name, log_map)
                    if not targets:
                        stats["no_match"] += 1
                        continue
                    u, srv, note = seg
                    try:
                        sid = int(it.get("vod_id") or 0)
                    except (TypeError, ValueError):
                        sid = 0
                    if sid and sid not in log_map:
                        pending_log.append((sid, targets[0], stid, int(lt),
                                            str(it.get("vod_name") or "")[:250]))
                        log_map[sid] = targets[0]
                    for vid in targets:
                        pending_merge.append((vid, src, sid, cfg["keep"], u, srv, note))
                    if len(pending_log) >= BATCH_LOG:
                        flush_logmap(pending_log, cfg["log_table"], dry, stats)
                    if len(pending_merge) >= BATCH_MERGE:
                        flush_merges(pending_merge, dry, batch_id, stats, samples, sample_cap)
                flush_logmap(pending_log, cfg["log_table"], dry, stats)
                flush_merges(pending_merge, dry, batch_id, stats, samples, sample_cap)
                stats["pages"] += 1
                page_done += 1
                pg += 1
                if not is_tail:
                    ss["pg"] = pg
                    if pagecount and pg > pagecount:
                        ss["done"] = True
                if stats["pages"] % 25 == 0:
                    if not dry:
                        st["sources"][src] = ss
                        save_state(st)
                    log("    进度 %s pg=%d/%s 扫描=%d 加线=%d 覆盖=%d 无匹配=%d 耗时=%d分钟" % (
                        src, pg, pagecount or "?", stats["scanned"],
                        stats["add"], stats["replace"], stats["no_match"],
                        int((time.time() - start) / 60)))
                if pagecount and pg > pagecount and not is_tail:
                    ss["done"] = True
                    log("    [%s] 全量翻页完成，共 %d 页" % (src, pagecount))
                    break
                time.sleep(PAGE_DELAY)
            if not dry:
                st["sources"][src] = ss
                save_state(st)
            log("--- [%s] 本轮结束 pg=%s done=%s%s ---" % (
                src, ss.get("pg"), ss.get("done"), "（DRY-RUN 未落断点）" if dry else ""))
    finally:
        if not dry:
            st["totals"] = dict(stats)
            save_state(st)
        fcntl.flock(lk, fcntl.LOCK_UN)
        lk.close()

    log("本轮汇总：%s" % json.dumps(stats, ensure_ascii=False))
    if dry:
        log("DRY-RUN 样例（前 %d 条）：" % len(samples))
        for s in samples:
            log("   " + json.dumps(s, ensure_ascii=False))
    log("四源全量并线结束，耗时 %d 分钟" % int((time.time() - start) / 60))
    return 0


if __name__ == "__main__":
    try:
        sys.exit(main())
    except Exception as e:
        log("FATAL: %s" % e)
        import traceback
        log(traceback.format_exc()[:1500])
        sys.exit(1)
