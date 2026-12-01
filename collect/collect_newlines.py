#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
电影天堂(dytt) / 魔都(modu) 采集器 —— 新片入库 + 同名老片并线
================================================================
设计要点（2026-11-04 方案确认）：
  * 新片入库；同名已有片【并线】（旧线路全部保留，只追加/更新本源线路）
  * 并线不限制 type_id：本站历史采集把 22/23(综艺/动漫) 映射反了，
    按 name+year 匹配才能命中老片，避免插出重复片
  * 本站 type_id 真实定义：20 电影 / 21 连续剧 / 22 综艺 / 23 动漫
  * 小批提交(每页<=20行)、内存守卫、30分钟上限、断点续采
  * 并线前把原四字段备份到 linebak 表，可精确回滚
  * 段数校验：from/url/server/note 的 $$$ 段数必须一致

用法（服务器上）：
  python3 collect_newlines.py --source dytt --dry-run --max-pages 5
  python3 collect_newlines.py --source modu --max-pages 200 --max-minutes 30
  python3 collect_newlines.py --source dytt --hours 24      # 全量采完后的增量模式
  python3 collect_newlines.py --source dytt --stats
  python3 collect_newlines.py --source dytt --reset         # 清断点从头全量
"""
import dd_config as _cfg
import os
import sys
import json
import time
import re
import signal
import subprocess
import urllib.request
from datetime import datetime

BASE_DIR = _cfg.BASE_DIR
sys.path.insert(0, BASE_DIR)
import collect_today as ct          # 只复用无副作用的工具函数

# ---- 源配置 ----
CFG = {
    "dytt": {
        "name": "电影天堂",
        "api": "http://caiji.dyttzyapi.com/api.php/provide/vod/",
        "log_table": "mac_dytt_log",
        "bak_table": "mac_vod_linebak_dytt",
        "keep_from": "dyttm3u8",
        # 源分类(32类) -> 本站 20电影/21连续剧/22综艺/23动漫；剔除 34伦理片/37动画片
        "type_plan": [
            (20, [1, 6, 7, 8, 9, 10, 11, 12, 20]),
            (21, [2, 13, 14, 15, 16, 21, 22, 23, 24, 36]),
            (22, [3, 25, 26, 27, 28]),
            (23, [4, 29, 30, 31, 32, 33]),
        ],
        "skip": [34, 37],
    },
    "modu": {
        "name": "魔都",
        "api": "https://caiji.moduapi.cc/api.php/provide/vod/",
        "log_table": "mac_modu_log",
        "bak_table": "mac_vod_linebak_modu",
        "keep_from": "modum3u8",
        # 源分类(42类) -> 本站；剔除 6里番/39伦理/40体育/41足球
        "type_plan": [
            (20, [7, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25]),
            (21, [8, 26, 27, 28, 29, 30, 31, 32, 33, 38]),
            (22, [9, 34, 35, 36, 37]),
            (23, [1, 2, 3, 4, 5, 42]),
        ],
        "skip": [6, 39, 40, 41],
    },
}

PAGE_DELAY = 0.30
MAX_RETRY = 3
MIN_MEM_MB = 300
UA = ("Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
      "(KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36")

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

STOP = {"flag": False}
START = time.time()


# ---------------- 基础工具 ----------------
def log(msg, src):
    line = "[%s] [%s] %s" % (datetime.now().strftime("%Y-%m-%d %H:%M:%S"), src, msg)
    print(line, flush=True)
    try:
        with open(os.path.join(BASE_DIR, "collect_newlines_%s.log" % src),
                  "a", encoding="utf-8") as f:
            f.write(line + "\n")
    except Exception:
        pass


def esc(v):
    return ct.esc(v)


def clean(s, limit=None):
    return ct.clean(s, limit)


def segs(s):
    return (s or "").split("$$$")


def seg_ok(pf, pu, ps, pn):
    return len(segs(pf)) == len(segs(pu)) == len(segs(ps)) == len(segs(pn))


def state_path(src, dry):
    suffix = ".dry" if dry else ""
    return os.path.join(BASE_DIR, "collect_newlines_%s_state%s.json" % (src, suffix))


def load_state(path):
    d = {"cursor": {}, "finished_types": [], "done": False,
         "total_scanned": 0, "total_inserted": 0, "total_merged": 0,
         "total_updated": 0,          "total_skipped": 0, "total_ambiguous": 0,
         "total_segbad": 0, "total_segfixed": 0}
    try:
        with open(path, "r", encoding="utf-8") as f:
            d.update(json.load(f))
    except Exception:
        pass
    return d


def save_state(path, st):
    tmp = path + ".tmp"
    with open(tmp, "w", encoding="utf-8") as f:
        json.dump(st, f, ensure_ascii=False, indent=1)
    os.replace(tmp, path)


def ensure_tables(cfg):
    ct.ensure_log_table(cfg["log_table"])
    ct.mysql(
        "CREATE TABLE IF NOT EXISTS `%s` ("
        " `vod_id` INT UNSIGNED NOT NULL PRIMARY KEY,"
        " `vod_play_from` VARCHAR(512) NOT NULL DEFAULT '',"
        " `vod_play_url` MEDIUMTEXT,"
        " `vod_play_server` VARCHAR(512) NOT NULL DEFAULT '',"
        " `vod_play_note` MEDIUMTEXT,"
        " `bak_time` INT UNSIGNED NOT NULL DEFAULT 0"
        ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='并线前原线路备份';" %
        cfg["bak_table"])


# ---------------- 抓源 ----------------
def fetch(api, query):
    url = api + "?" + query
    last = None
    for attempt in range(1, MAX_RETRY + 1):
        try:
            req = urllib.request.Request(url, headers={
                "User-Agent": UA, "Accept": "application/json, text/plain, */*"})
            with urllib.request.urlopen(req, timeout=45) as r:
                return json.loads(r.read().decode("utf-8", "replace"))
        except Exception as e:
            last = e
            if attempt < MAX_RETRY:
                time.sleep(1.5 * attempt)
    raise RuntimeError("抓取失败 %s : %s" % (query, last))


def pick_play(it, keep):
    """只取目标线路那一组；返回 (from,url,server,note)，无有效地址返回 None。"""
    fr, urls = segs(it.get("vod_play_from")), segs(it.get("vod_play_url"))
    srv, note = segs(it.get("vod_play_server")), segs(it.get("vod_play_note"))
    try:
        i = fr.index(keep)
    except ValueError:
        return None
    u = urls[i] if i < len(urls) else ""
    if not u:
        return None
    return (keep, u,
            (srv[i] if i < len(srv) and srv[i] else "no"),
            (note[i] if i < len(note) else ""))


def build_row(it, local_tid, now, play):
    ts = ct.bj_ts(it.get("vod_time")) or now
    pf, pu, ps, pn = play
    return {
        "type_id": local_tid, "type_id_1": local_tid,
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
        "vod_time": ts, "vod_time_add": now, "vod_time_make": now,
        "vod_content": it.get("vod_content") or "",
        "vod_play_from": pf, "vod_play_server": ps,
        "vod_play_note": pn, "vod_play_url": pu,
        "vod_down_from": clean(it.get("vod_down_from"), 255),
        "vod_down_server": clean(it.get("vod_down_server"), 255),
        "vod_down_note": clean(it.get("vod_down_note"), 255),
        "vod_down_url": it.get("vod_down_url") or "",
        "vod_plot_name": it.get("vod_plot_name") or "",
        "vod_plot_detail": it.get("vod_plot_detail") or "",
    }


# ---------------- 入库 / 并线 ----------------
def insert_rows(cfg, rows, meta, now):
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
    sql = "INSERT INTO mac_vod (%s) VALUES %s;\nSELECT LAST_INSERT_ID();" % (
        cols, ",".join(values))
    out = ct.mysql(sql)
    first = 0
    for tok in out.split():
        if tok.strip().isdigit():
            first = int(tok)
    if not first:
        return (0, 0)
    logs = ["(%d,%d,%d,%d,%s,%d)" % (
        meta[i][0], first + i, meta[i][1], r["type_id"], esc(r["vod_name"]), now)
        for i, r in enumerate(rows)]
    ct.mysql("INSERT INTO `%s` (src_id,vod_id,src_type_id,local_type_id,vod_name,add_time) "
             "VALUES %s;" % (cfg["log_table"], ",".join(logs)))
    return (first, len(rows))


def src_map(cfg, ids):
    """已处理的源片 -> 本地 vod_id"""
    if not ids:
        return {}
    out = ct.mysql("SELECT src_id,vod_id FROM `%s` WHERE src_id IN (%s);" % (
        cfg["log_table"], ",".join(str(int(i)) for i in ids)))
    res = {}
    for line in out.splitlines():
        p = line.split("\t")
        if len(p) >= 2 and p[0].isdigit() and p[1].isdigit():
            res[int(p[0])] = int(p[1])
    return res


def find_existing(names):
    """按片名查已有片（不限 type_id，绕开历史分类错乱）；走 vod_name 索引。"""
    if not names:
        return {}
    sql = ("SELECT CONCAT_WS(0x1f, vod_id, vod_name, vod_year, vod_play_from, "
           "vod_play_url, vod_play_server, vod_play_note, COALESCE(vod_time,0)) "
           "FROM mac_vod WHERE vod_name IN (%s);" %
           ",".join(esc(n) for n in names))
    out = ct.mysql(sql)
    res = {}
    for line in out.splitlines():
        p = line.split("\x1f")
        if len(p) < 8:
            continue
        # (vod_id, year, from, url, server, note, time)
        res.setdefault(p[1], []).append(
            (p[0], p[2], p[3], p[4], p[5], p[6], p[7]))
    return res


def backup_rows(cfg, vod_ids):
    if not vod_ids:
        return
    ct.mysql("INSERT IGNORE INTO `%s` "
             "(vod_id,vod_play_from,vod_play_url,vod_play_server,vod_play_note,bak_time) "
             "SELECT vod_id,vod_play_from,vod_play_url,vod_play_server,vod_play_note,%d "
             "FROM mac_vod WHERE vod_id IN (%s);" % (
                 cfg["bak_table"], ct.now_ts(),
                 ",".join(str(int(i)) for i in vod_ids)))


def merge_rows(cfg, rows, st, dry):
    """同名老片并线：旧线路全保留，本源线路追加或覆盖。
    同名多版本(本站历史重复片) -> 全部并线(最多3条)，保证前台去重选哪条都能看到新线路。
    历史段数不齐 -> 以 from 段数为准补齐，不丢弃旧线路。返回 (变更数, 目标id列表)。"""
    names = [r["vod_name"] for r in rows]
    exist = find_existing(names)
    ups, touched = [], []
    for r in rows:
        cands = exist.get(r["vod_name"]) or []
        sy = clean(r.get("vod_year"))
        if sy:
            same = [c for c in cands if (c[1] or "") == sy]
            if same:
                cands = same
        if not cands:
            continue
        if len(cands) > 3:
            # 优先线路多 / 更新时间新的记录，控制写放大
            cands = sorted(cands,
                           key=lambda c: (len(segs(c[2])), int(c[6] or 0)),
                           reverse=True)[:3]
            st["total_ambiguous"] += 1
        nf, nu, ns, nn = (r["vod_play_from"], r["vod_play_url"],
                          r["vod_play_server"], r["vod_play_note"])
        for hit in cands:
            vid, _yr, v_from, v_url, v_srv, v_note, old_time = hit
            if not r.get("_resolved_vod_id"):
                r["_resolved_vod_id"] = int(vid)
            f_list = segs(v_from)
            u_list = segs(v_url)
            s_list = segs(v_srv)
            n_list = segs(v_note)
            if len(f_list) == 1 and not f_list[0]:
                f_list = []
            base = len(f_list)
            if not seg_ok(v_from, v_url, v_srv, v_note):
                st["total_segfixed"] += 1
            # 以 from 段数为准补齐/截断，旧线路一条不丢
            u_list = u_list[:base] + [""] * max(0, base - len(u_list))
            s_list = s_list[:base] + ["no"] * max(0, base - len(s_list))
            n_list = n_list[:base] + [""] * max(0, base - len(n_list))
            changed = False
            if nf in f_list:
                i = f_list.index(nf)
                if (u_list[i], s_list[i], n_list[i]) != (nu, ns, nn):
                    u_list[i], s_list[i], n_list[i] = nu, ns, nn
                    changed = True
            else:
                f_list.append(nf)
                u_list.append(nu)
                s_list.append(ns if ns else "no")
                n_list.append(nn)
                changed = True
            pf, pu, ps, pn = ("$$$".join(f_list), "$$$".join(u_list),
                              "$$$".join(s_list), "$$$".join(n_list))
            if not seg_ok(pf, pu, ps, pn):
                st["total_segbad"] += 1
                continue
            try:
                newer = int(r.get("vod_time") or 0) > int(old_time or 0)
            except Exception:
                newer = False
            if not changed and not newer:
                continue
            meta_sql = ""
            if newer:
                meta_sql = (", vod_remarks=%s, vod_serial=%s, vod_total=%d, "
                            "vod_isend=%d, vod_state=%s, vod_time=%d, vod_publish_time=%d" % (
                                esc(r.get("vod_remarks")), esc(r.get("vod_serial")),
                                int(r.get("vod_total") or 0), int(r.get("vod_isend") or 0),
                                esc(r.get("vod_state")), int(r.get("vod_time") or 0),
                                int(r.get("vod_time") or 0)))
            ups.append("UPDATE mac_vod SET vod_play_from=%s, vod_play_url=%s, "
                       "vod_play_server=%s, vod_play_note=%s, vod_time_make=%d%s "
                       "WHERE vod_id=%s;" % (
                           esc(pf), esc(pu), esc(ps), esc(pn), ct.now_ts(), meta_sql, vid))
            touched.append(int(vid))
    if not ups:
        return (0, [])
    if dry:
        return (len(ups), [])
    backup_rows(cfg, touched)
    ct.mysql("\n".join(ups))            # 每页最多 60 条，小批提交
    return (len(ups), touched)


# ---------------- 单页处理 ----------------
def src_to_local(cfg):
    m = {}
    for lt, ids in cfg["type_plan"]:
        for sid in ids:
            m[sid] = lt
    return m


def process_page(lst, cfg, st, dry, src):
    m = src_to_local(cfg)
    now = ct.now_ts()
    cand, meta = [], []
    for it in lst:
        sid, stid = it.get("vod_id"), it.get("type_id")
        if not sid or not stid:
            st["total_skipped"] += 1
            continue
        try:
            stid = int(stid)
        except Exception:
            st["total_skipped"] += 1
            continue
        if stid in cfg["skip"] or stid not in m:
            st["total_skipped"] += 1
            continue
        play = pick_play(it, cfg["keep_from"])
        if not play:
            st["total_skipped"] += 1
            continue
        r = build_row(it, m[stid], now, play)
        if not r["vod_name"]:
            st["total_skipped"] += 1
            continue
        r["_src_id"] = int(sid)
        r["_src_type_id"] = stid
        cand.append(r)
        meta.append((int(sid), stid))
    st["total_scanned"] += len(lst)
    if not cand:
        return

    if dry:
        log("本页候选 %d 部（dry 不查库）：%s" % (
            len(cand), " / ".join(r["vod_name"] for r in cand[:3])), src)
        return

    have = src_map(cfg, [x[0] for x in meta])
    exist = find_existing([r["vod_name"] for r in cand])
    new_rows, new_meta, dup_rows = [], [], []
    for i, r in enumerate(cand):
        sid, stid = meta[i]
        if sid in have:
            r["_target_vod_id"] = have[sid]
            dup_rows.append(r)                  # 已采过 -> 更新集数/线路
            continue
        if r["vod_name"] in exist:
            dup_rows.append(r)                  # 同名已有 -> 并线
            continue
        new_rows.append(r)
        new_meta.append(meta[i])

    log("本页：入库 %d / 并线 %d / 跳过 %d" % (
        len(new_rows), len(dup_rows),
        st["total_skipped"]), src)
    merged = 0
    if dup_rows:
        try:
            n, touched = merge_rows(cfg, dup_rows, st, False)
            merged = n
            st["total_merged"] += n
            if touched:
                # 已并线的源片写入日志表，避免下次重复处理
                vals = ["(%d,%d,%d,%d,%s,%d)" % (
                    int(r["_src_id"]), int(r["_resolved_vod_id"]),
                    int(r["_src_type_id"]), r["type_id"],
                    esc(r["vod_name"]), now)
                    for r in dup_rows
                    if int(r.get("_resolved_vod_id") or 0) > 0]
                if vals:
                    ct.mysql("INSERT IGNORE INTO `%s` "
                             "(src_id,vod_id,src_type_id,local_type_id,vod_name,add_time) "
                             "VALUES %s;" % (cfg["log_table"], ",".join(vals)))
        except Exception as e:
            log("!! 并线失败: %s" % e, src)
    if new_rows:
        try:
            first, n = insert_rows(cfg, new_rows, new_meta, now)
            st["total_inserted"] += n
        except Exception as e:
            log("!! 入库失败: %s" % e, src)
    st["total_updated"] += merged


# ---------------- 主流程 ----------------
def on_signal(signum, frame):
    STOP["flag"] = True


def main():
    args = sys.argv[1:]
    def opt(flag, default=None, cast=str):
        if flag in args and args.index(flag) + 1 < len(args):
            return cast(args[args.index(flag) + 1])
        return default
    src = opt("--source", "dytt")
    if src not in CFG:
        print("未知源 %s，可用: %s" % (src, ",".join(CFG)))
        return 1
    cfg = CFG[src]
    dry = "--dry-run" in args
    hours = opt("--hours", 0, int)
    max_pages = opt("--max-pages", 0, int)
    max_minutes = opt("--max-minutes", 30, int)
    path = state_path(src, dry)
    if "--reset" in args:
        try:
            os.remove(path)
        except Exception:
            pass
    st = load_state(path)
    if "--stats" in args:
        print(json.dumps(st, ensure_ascii=False, indent=2))
        return 0
    if not hours and st.get("done"):
        hours = 25          # 全量已完成 -> 自动切换为每日增量，避免空跑

    signal.signal(signal.SIGTERM, on_signal)
    signal.signal(signal.SIGINT, on_signal)
    if not dry:
        ensure_tables(cfg)
    log("=" * 60, src)
    log("%s 采集启动%s | 模式=%s | 页上限=%s | 时长上限=%s分钟" % (
        cfg["name"], " (DRY-RUN 不写库)" if dry else "",
        ("增量 h=%dh" % hours) if hours else "全量按分类",
        max_pages or "无", max_minutes), src)
    log("接口 %s | 保留线路 %s" % (cfg["api"], cfg["keep_from"]), src)

    pages_run = 0
    plan = cfg["type_plan"]
    deadline = START + max_minutes * 60

    if hours:
        # 增量：全站按更新时间翻页
        page = int(st["cursor"].get("h", 1))
        while True:
            if STOP["flag"] or time.time() > deadline:
                log("达到停止条件，保存断点", src)
                break
            if max_pages and pages_run >= max_pages:
                break
            if not ct.wait_for_memory():
                break
            try:
                d = fetch(cfg["api"], "ac=videolist&h=%d&pg=%d" % (hours, page))
            except Exception as e:
                log("!! %s" % e, src)
                break
            lst = d.get("list") or []
            if not lst:
                st["cursor"].pop("h", None)
                break
            process_page(lst, cfg, st, dry, src)
            page += 1
            pages_run += 1
            st["cursor"]["h"] = page
            save_state(path, st)
            if int(d.get("pagecount") or 0) and page > int(d.get("pagecount")):
                # 本轮已翻完当日窗口：清掉增量游标，下轮从 pg=1 重新取，
                # 否则 cursor['h'] 停在 pagecount+1，下一轮会空跑一次（隔轮空跑）。
                st["cursor"].pop("h", None)
                save_state(path, st)
                break
            time.sleep(PAGE_DELAY)
    else:
        # 全量：按源分类逐个翻页，断点续采
        for local_tid, ids in plan:
            for stid in ids:
                key = str(stid)
                if key in st["finished_types"]:
                    continue
                page = int(st["cursor"].get(key, 1))
                while True:
                    if STOP["flag"] or time.time() > deadline:
                        save_state(path, st)
                        log("达到停止条件，保存断点（下次续采）", src)
                        print_summary(st, src)
                        return 0
                    if max_pages and pages_run >= max_pages:
                        save_state(path, st)
                        log("已达 --max-pages=%d，保存断点" % max_pages, src)
                        print_summary(st, src)
                        return 0
                    if not dry and not ct.wait_for_memory():
                        save_state(path, st)
                        log("内存持续不足，安全停止", src)
                        print_summary(st, src)
                        return 0
                    try:
                        d = fetch(cfg["api"], "ac=videolist&t=%d&pg=%d" % (stid, page))
                    except Exception as e:
                        log("!! 分类 %d 第 %d 页 %s，跳过该分类" % (stid, page, e), src)
                        break
                    lst = d.get("list") or []
                    pagecount = int(d.get("pagecount") or 0)
                    if not lst:
                        st["finished_types"].append(key)
                        st["cursor"].pop(key, None)
                        save_state(path, st)
                        break
                    process_page(lst, cfg, st, dry, src)
                    page += 1
                    pages_run += 1
                    st["cursor"][key] = page
                    save_state(path, st)
                    if pagecount and page > pagecount:
                        st["finished_types"].append(key)
                        st["cursor"].pop(key, None)
                        save_state(path, st)
                        break
                    time.sleep(PAGE_DELAY)
        st["done"] = True
        save_state(path, st)
        log("全量采集完成，后续建议改用 --hours 增量模式", src)

    save_state(path, st)
    print_summary(st, src)
    return 0


def print_summary(st, src):
    log("本轮汇总：扫描 %d / 入库 %d / 并线 %d / 跳过 %d / 多版本截断 %d / 段补齐 %d / 段错位 %d" % (
        st["total_scanned"], st["total_inserted"], st["total_merged"],
        st["total_skipped"], st["total_ambiguous"],
        st.get("total_segfixed", 0), st["total_segbad"]), src)


if __name__ == "__main__":
    sys.exit(main())
