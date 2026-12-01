#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""天微 TW 官方页采集（2026-11-13 · v2 新增+更新）

源：https://cj.tianwe.cn/api.php/provide/vod/ （苹果CMS V10 JSON）
特点：vod_play_url 是官方播放页（v.qq.com / iqiyi / youku / mgtv / bilibili），**不是 m3u8**。
     播放链路：vodplayer.php 的 `tw`(自营线路, ps=1, parse=/xnuw.php?url=) -> 服务端按域名分流
     腾讯 -> xnuw(H.264 1080P，PC 可播)；其他平台 -> wuleiyun(4K/HEVC)。

v2 规则（2026-11-13 用户确认）：
  1. 线路统一成一个标识 TW_FROM='tw'，前台显示名由播放器配置决定（自营线路），不再分平台。
  2. **新增 + 更新**：库里没有 -> INSERT；已有同名同分类 -> UPDATE，把自营线路追加/替换进该片，
     并同步集数（vod_serial / vod_remarks / vod_total / vod_time）。不再"跳过重名"。
  3. 已有片**不改分类、不改片名**，只动播放字段与集数，避免打乱现有分类体系。

与 collect_yaya.py 的关键差异：它的 normalize_play() 会把不含 .m3u8/.mp4 的段丢掉，
官方页全是 .html，照抄会得到 0 条播放地址。本脚本保留官方页 URL。

用法：
  python3 collect_tw.py --dry-run --max-pages 1
  python3 collect_tw.py --since 24 --max-pages 200    # 每日增量
  python3 collect_tw.py                               # 全量（5366 页）
  nohup flock -n /tmp/collect_tw_full.lock nice -n19 ionice -c3 python3 -u collect_tw.py > collect_tw_full.out 2>&1 &
"""
import dd_config as _cfg
import os
import re
import sys
import json
import time
import calendar
import subprocess
import urllib.request
from datetime import datetime

API = "https://cj.tianwe.cn/api.php/provide/vod/"
BASE_DIR = _cfg.BASE_DIR
LOG_FILE = os.path.join(BASE_DIR, "collect_tw.log")

DOCKER_DB = _cfg.DOCKER_DB
DB_USER = _cfg.DB_USER
DB_PASS = _cfg.DB_PASS
DB_NAME = _cfg.DB_NAME
LOG_TABLE = "mac_tw_log"

QUOTA_BYTES = 10 * 1024 ** 3     # mac_vod 体积闸门 10 GiB
MEM_FLOOR_MB = 300               # MemAvailable 低于此值暂停
PAGE_DELAY = 0.40
MAX_RETRY = 3
BATCH = 200

UA = ("Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
      "(KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36")

# 源分类 -> 本站 type_id（20电影 21连续剧 22综艺 23动漫 54纪录片 55短剧）
TYPE_MAP = {1: 20, 2: 21, 3: 22, 4: 23, 5: 23, 6: 54, 7: 55}

# 只采这些平台的官方页（解析层已按域名自动分流，前台统一显示「自营线路」）
PLAY_FROM_OK = {"qq", "qiyi", "youku", "mgtv", "bilibili"}
TW_FROM = "tw"

FIELDS = [
    "type_id", "type_id_1", "vod_name", "vod_sub", "vod_en", "vod_status",
    "vod_letter", "vod_color", "vod_tag", "vod_class", "vod_pic", "vod_pic_thumb",
    "vod_pic_slide", "vod_pic_original", "vod_actor", "vod_director", "vod_writer",
    "vod_blurb", "vod_remarks", "vod_pubdate", "vod_publish_time", "vod_total",
    "vod_serial", "vod_area", "vod_lang", "vod_year", "vod_version", "vod_state",
    "vod_isend", "vod_level", "vod_duration", "vod_score", "vod_score_all",
    "vod_score_num", "vod_time", "vod_time_add", "vod_time_make", "vod_content",
    "vod_play_from", "vod_play_server", "vod_play_note", "vod_play_url",
    "vod_down_from", "vod_down_server", "vod_down_note", "vod_down_url",
    "vod_plot_name", "vod_plot_detail",
]


# ---------------- 基础 ----------------
def log(msg):
    line = "[%s] %s" % (datetime.now().strftime("%Y-%m-%d %H:%M:%S"), msg)
    print(line, flush=True)
    try:
        with open(LOG_FILE, "a", encoding="utf-8") as f:
            f.write(line + "\n")
    except Exception:
        pass


def clean(s, limit=None):
    if s is None:
        return ""
    s = re.sub(r"[\u200b\u200c\u200d\ufeff\u00a0]", "", str(s)).strip()
    if limit and len(s) > limit:
        s = s[:limit]
    return s


def esc(v):
    if v is None:
        return "NULL"
    s = str(v).replace("\\", "\\\\").replace("'", "\\'")
    s = s.replace("\r", "").replace("\n", "\\n")
    return "'" + s + "'"


def mysql(sql, timeout=180):
    cmd = [
        "sudo", "docker", "exec", "-i", DOCKER_DB,
        "mysql", "-u" + DB_USER, "-p" + DB_PASS,
        "--default-character-set=utf8mb4", "-N", "-B", DB_NAME,
    ]
    p = subprocess.run(cmd, input=sql.encode("utf-8"), capture_output=True, timeout=timeout)
    if p.returncode != 0:
        err = p.stderr.decode("utf-8", "replace")
        hits = [l.strip() for l in err.splitlines() if "ERROR" in l.upper()]
        raise RuntimeError("MySQL 错误: " + (hits[0] if hits else err[:300]))
    return p.stdout.decode("utf-8", "replace")


def table_bytes():
    out = mysql("SELECT IFNULL(data_length,0)+IFNULL(index_length,0) FROM information_schema.tables "
                "WHERE table_schema='%s' AND table_name='mac_vod';" % DB_NAME)
    return int(out.strip() or 0)


def mem_available_mb():
    try:
        with open("/proc/meminfo", encoding="utf-8") as f:
            for line in f:
                if line.startswith("MemAvailable:"):
                    return int(line.split()[1]) // 1024
    except Exception:
        pass
    return 99999


def guard(where):
    mb = table_bytes()
    if mb >= QUOTA_BYTES:
        raise RuntimeError("mac_vod 已达 %.1f GiB 闸门（%s）" % (mb / 1024 ** 3, where))
    free = mem_available_mb()
    if free < MEM_FLOOR_MB:
        raise RuntimeError("MemAvailable %d MB < %d MB（%s）" % (free, MEM_FLOOR_MB, where))


def bj_ts(s):
    s = clean(s)
    if not s:
        return 0
    for fmt in ("%Y-%m-%d %H:%M:%S", "%Y-%m-%d", "%Y/%m/%d %H:%M:%S"):
        try:
            return int(calendar.timegm(datetime.strptime(s, fmt).timetuple()) - 8 * 3600)
        except Exception:
            continue
    return 0


def fetch(page, since_hours=0, tid=0):
    url = "%s?ac=videolist&pg=%d" % (API, page)
    if since_hours:
        url += "&h=%d" % since_hours
    if tid:
        url += "&t=%d" % tid
    last = None
    for attempt in range(1, MAX_RETRY + 1):
        try:
            req = urllib.request.Request(url, headers={"User-Agent": UA,
                                                       "Accept": "application/json, text/plain, */*"})
            with urllib.request.urlopen(req, timeout=45) as r:
                return json.loads(r.read().decode("utf-8", "replace"))
        except Exception as e:
            last = e
            if attempt < MAX_RETRY:
                time.sleep(1.5 * attempt)
    raise RuntimeError("抓取失败 pg=%s : %s" % (page, last))


# ---------------- 数据 ----------------
def norm_play_url(pu):
    """官方页 URL 原样保留，只把集名 1$url 规整成 第1集$url。"""
    segs = []
    for seg in (pu or "").split("#"):
        seg = seg.strip()
        if not seg:
            continue
        name, _, u = seg.partition("$")
        u = u.strip()
        if not u.startswith("http"):
            continue
        name = name.strip()
        if re.fullmatch(r"\d+", name):
            name = "第%s集" % name
        segs.append("%s$%s" % (name or "正片", u))
    return "#".join(segs)


def build_row(it, now):
    src_tid = int(it.get("type_id") or 0)
    local_tid = TYPE_MAP.get(src_tid, 20)
    pu = norm_play_url(it.get("vod_play_url"))
    ts = bj_ts(it.get("vod_time")) or now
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
        "vod_score": round(float(it.get("vod_score") or 0), 1),
        "vod_score_all": int(it.get("vod_score_all") or 0),
        "vod_score_num": int(it.get("vod_score_num") or 0),
        "vod_time": ts,
        "vod_time_add": now,
        "vod_time_make": now,
        "vod_content": it.get("vod_content") or "",
        "vod_play_from": TW_FROM,
        "vod_play_server": "no",
        "vod_play_note": "",
        "vod_play_url": pu,
        "vod_down_from": "", "vod_down_server": "", "vod_down_note": "", "vod_down_url": "",
        "vod_plot_name": "", "vod_plot_detail": "",
    }


SEP = "\x1f"


def existing_rows(names):
    """已存在片：{(name, type_id): [ {vod_id, year, pf, pu, ps, pn}, ... ]}"""
    if not names:
        return {}
    sql = ("SELECT CONCAT_WS(0x1f, vod_id, vod_name, type_id, IFNULL(vod_year,''), "
           "IFNULL(vod_play_from,''), IFNULL(vod_play_server,''), IFNULL(vod_play_note,''), "
           "REPLACE(IFNULL(vod_play_url,''), CHAR(10), '')) "
           "FROM mac_vod WHERE vod_name IN (%s);" % ",".join(esc(n) for n in names))
    out = mysql(sql, timeout=300)
    res = {}
    for line in out.splitlines():
        p = line.split(SEP)
        if len(p) < 8:
            continue
        key = (p[1], p[2].strip())
        try:
            vid = int(p[0])
        except Exception:
            continue
        res.setdefault(key, []).append({
            "vod_id": vid, "year": (p[3] or "").strip(),
            "pf": p[4], "ps": p[5], "pn": p[6], "pu": p[7],
        })
    return res


def pick_existing(cands, row):
    """同名同分类多条时：优先年份相同，其次 vod_id 最小（最老那条）"""
    y = clean(row.get("vod_year"))
    same = [c for c in cands if y and c["year"] == y]
    pool = same or cands
    return sorted(pool, key=lambda c: c["vod_id"])[0]


def merge_line(pf, pu, ps, pn, new_url):
    """把自营线路写进该片：已有 tw 段 -> 替换；没有 -> 追加到末尾"""
    fl = [x for x in (pf or "").split("$$$") if x != ""]
    ul = (pu or "").split("$$$") if pu else []
    sl = (ps or "").split("$$$") if ps else []
    nl = (pn or "").split("$$$") if pn else []
    while len(ul) < len(fl):
        ul.append("")
    while len(sl) < len(fl):
        sl.append("no")
    while len(nl) < len(fl):
        nl.append("")
    if TW_FROM in fl:
        i = fl.index(TW_FROM)
        ul[i] = new_url
        act = "replace"
    else:
        fl.append(TW_FROM)
        ul.append(new_url)
        sl.append("no")
        nl.append("")
        act = "append"
    return "$$$".join(fl), "$$$".join(ul), "$$$".join(sl), "$$$".join(nl), act


def ensure_log_table():
    mysql("CREATE TABLE IF NOT EXISTS `%s` ("
          "id INT AUTO_INCREMENT PRIMARY KEY, src_id INT NOT NULL, vod_id INT NOT NULL,"
          "src_type_id INT, local_type_id INT, vod_name VARCHAR(255), add_time INT,"
          "UNIQUE KEY uk_src (src_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;" % LOG_TABLE)


def insert_rows(rows, now):
    if not rows:
        return 0
    cols = ",".join("`%s`" % f for f in FIELDS)
    vals = []
    for r in rows:
        cells = []
        for f in FIELDS:
            v = r[f]
            cells.append(str(v) if isinstance(v, (int, float)) else esc(v))
        vals.append("(" + ",".join(cells) + ")")
    out = mysql("INSERT INTO mac_vod (%s) VALUES %s;\nSELECT LAST_INSERT_ID();" % (cols, ",".join(vals)))
    first = 0
    for tok in out.split():
        if tok.strip().isdigit():
            first = int(tok)
    if not first:
        raise RuntimeError("插入未返回自增 ID")
    logs = []
    for i, r in enumerate(rows):
        logs.append("(%d,%d,%d,%d,%s,%d)" % (
            r["_src_id"], first + i, r["_src_tid"], r["type_id"], esc(r["vod_name"]), now))
    mysql("INSERT IGNORE INTO `%s` (src_id,vod_id,src_type_id,local_type_id,vod_name,add_time) VALUES %s;"
          % (LOG_TABLE, ",".join(logs)))
    return len(rows)


def upsert_log(rows, now):
    """把 update 命中的片也写进 mac_tw_log（补线片原本无映射）。"""
    logs = []
    for r in rows:
        sid = int(r.get("_src_id") or 0)
        vid = int((r.get("_old") or {}).get("vod_id") or 0)
        if not sid or not vid:
            continue
        logs.append("(%d,%d,%d,%d,%s,%d)" % (
            sid, vid, int(r.get("_src_tid") or 0), int(r.get("type_id") or 0),
            esc(r["vod_name"]), now))
    for i in range(0, len(logs), 200):
        mysql("INSERT INTO `%s` (src_id,vod_id,src_type_id,local_type_id,vod_name,add_time) VALUES %s "
              "ON DUPLICATE KEY UPDATE vod_id=VALUES(vod_id),src_type_id=VALUES(src_type_id),"
              "local_type_id=VALUES(local_type_id),vod_name=VALUES(vod_name);"
              % (LOG_TABLE, ",".join(logs[i:i + 200])))
    return len(logs)

def update_rows(rows, now):
    """已有片：合并自营线路 + 同步集数；返回 (替换数, 追加数)"""
    rep = app = 0
    for r in rows:
        old = r["_old"]
        pf, pu, ps, pn, act = merge_line(old["pf"], old["pu"], old["ps"], old["pn"], r["vod_play_url"])
        # 线路没变就只更集数，省一次整行重写
        same_line = (pf == old["pf"] and pu == old["pu"])
        sets = ["vod_serial=%s" % esc(r["vod_serial"]),
                "vod_remarks=%s" % esc(r["vod_remarks"]),
                "vod_total=%d" % int(r["vod_total"] or 0),
                "vod_time=%d" % int(r["vod_time"] or now)]
        if not same_line:
            sets += ["vod_play_from=%s" % esc(pf),
                     "vod_play_url=%s" % esc(pu),
                     "vod_play_server=%s" % esc(ps),
                     "vod_play_note=%s" % esc(pn),
                     "vod_time_make=%d" % now]
        mysql("UPDATE mac_vod SET %s WHERE vod_id=%d;" % (",".join(sets), int(old["vod_id"])), timeout=120)
        if not same_line:
            if act == "replace":
                rep += 1
            else:
                app += 1
    upsert_log(rows, now)
    return rep, app


def main():
    dry = "--dry-run" in sys.argv
    max_pages = 0
    since = 0
    tid = 0
    for i, a in enumerate(sys.argv):
        if a == "--max-pages" and i + 1 < len(sys.argv):
            max_pages = int(sys.argv[i + 1])
        if a == "--since" and i + 1 < len(sys.argv):
            since = int(sys.argv[i + 1])
        if a == "--type" and i + 1 < len(sys.argv):
            tid = int(sys.argv[i + 1])

    if "--stats" in sys.argv:
        print("mac_vod 体积 %.2f GiB / 闸门 %.0f GiB" % (table_bytes() / 1024 ** 3, QUOTA_BYTES / 1024 ** 3))
        print("MemAvailable %d MB" % mem_available_mb())
        print("采集记录：", mysql("SELECT COUNT(*) FROM `%s`;" % LOG_TABLE).strip())
        print("自营线路片数：", mysql("SELECT COUNT(*) FROM mac_vod WHERE vod_play_from LIKE '%%tw%%';").strip())
        return 0

    now = int(time.time())
    ensure_log_table()
    log("=" * 60)
    log("开始 v2(新增+更新)：dry_run=%s max_pages=%s since=%sh type=%s"
        % (dry, max_pages or "∞", since, tid or "全"))

    page = 1
    pagecount = 1
    scanned = added = hit = nodata = rep = app = 0

    while page <= pagecount:
        if max_pages and page > max_pages:
            log("已达 --max-pages=%d 上限，停止（非完成）" % max_pages)
            break
        data = fetch(page, since_hours=since, tid=tid)
        pagecount = int(data.get("pagecount") or 1)
        lst = data.get("list") or []
        if not lst:
            log("第 %d 页空，结束" % page)
            break
        scanned += len(lst)

        cand = []
        for it in lst:
            if clean(it.get("vod_play_from")) not in PLAY_FROM_OK:
                nodata += 1
                continue
            if not norm_play_url(it.get("vod_play_url")):
                nodata += 1
                continue
            cand.append(it)

        rows = [build_row(it, now) for it in cand]
        db = existing_rows([r["vod_name"] for r in rows])
        pick, upd = [], []
        for it, r in zip(cand, rows):
            r["_src_id"] = int(it.get("vod_id") or 0)
            r["_src_tid"] = int(it.get("type_id") or 0)
            k = (r["vod_name"], str(r["type_id"]))
            if k in db:
                r["_old"] = pick_existing(db[k], r)
                upd.append(r)
                hit += 1
            else:
                pick.append(r)

        if dry:
            for r in pick[:3]:
                log("  [dry-新] %s | type=%s | 首集=%s" % (
                    r["vod_name"], r["type_id"], r["vod_play_url"].split("#")[0][:80]))
            for r in upd[:3]:
                log("  [dry-更] %s | vod_id=%s | 原有线路=%s" % (
                    r["vod_name"], r["_old"]["vod_id"], r["_old"]["pf"][:60]))
            log("  [dry] 本页 新增 %d / 更新 %d（未写库）" % (len(pick), len(upd)))
        else:
            guard("page %d" % page)
            for i in range(0, len(pick), BATCH):
                added += insert_rows(pick[i:i + BATCH], now)
            if upd:
                a_, b_ = update_rows(upd, now)
                rep += a_
                app += b_
        log("第 %d/%d 页：扫描 %d，新增 %d，更新 %d，无官方页 %d | 累计 新增%d/更%d"
            % (page, pagecount, len(lst), len(pick), len(upd), nodata, added, hit))
        page += 1
        time.sleep(PAGE_DELAY)

    log("结束：扫描 %d，新增 %d，命中已有 %d（其中补线 %d、换线 %d），无官方页 %d"
        % (scanned, added, hit, app, rep, nodata))
    log("=" * 60)
    return 0


if __name__ == "__main__":
    sys.exit(main())
