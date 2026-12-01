# -*- coding: utf-8 -*-
"""采集运行记录：把每一轮结果落成 JSON，供后台「采集运行」页读取。

为什么不用日志里的汇总数字：
  collect_bfzy / collect_xgzy / collect_newlines 的汇总行打印的是
  st["total_*"] —— 持久化在 *_state.json 里的**累计值**（自 11-06 起），
  不是本轮增量。直接展示会把「累计入库 431 部」误读成本轮入库 431 部。
  因此：运行前快照四源 state 计数，运行后再快照，取差作为本轮增量。
  只有 360zy 的日志行（"完成：入库 x / 更新 y"）是真正的单轮数值。

用法：
  collect_run_record.py --snapshot /tmp/before.json          # 运行前
  collect_run_record.py --added 5 --sec 62 --rc 0 \
                        --before /tmp/before.json \
                        --vod-before 181850 --vod-after 181855 # 运行后

输出（均在 web 根 maccms10/ 下，PHP 容器可读）：
  _dd_collect_last.json     最近一轮完整记录（覆盖）
  _dd_collect_history.jsonl 历史记录（追加，只保留最近 300 行）

只读日志/状态 + 只写这两个状态文件，不碰数据库、不碰采集逻辑。
"""
import dd_config as _cfg
import argparse
import json
import os
import re
import time

BASE = _cfg.BASE_DIR
WEB = os.path.join(BASE, "maccms10")
LAST = os.path.join(WEB, "_dd_collect_last.json")
HIST = os.path.join(WEB, "_dd_collect_history.jsonl")
MAX_LINES = 300

STATE_FILES = {
    "360zy": "collect_360zy_state.json",
    "bfzy": "collect_bfzy_state.json",
    "xgzy": "collect_xgzy_state.json",
    "dytt": "collect_newlines_dytt_state.json",
}
# 记录字段 -> state 里的键
FIELD_MAP = {
    "scan": "total_scanned",
    "in": "total_inserted",
    "upd": "total_updated",
    "merge": "total_merged",
    "skip": "total_skipped",
}


def tail(path, n=400):
    if not os.path.isfile(path):
        return []
    try:
        with open(path, "r", encoding="utf-8", errors="ignore") as f:
            return f.read().splitlines()[-n:]
    except Exception:
        return []


def read_json(path):
    try:
        with open(path, "r", encoding="utf-8", errors="ignore") as f:
            a = json.load(f)
        return a if isinstance(a, dict) else {}
    except Exception:
        return {}


def snapshot():
    """四源 state 计数快照。缺失的源不出现在结果里（后续按 — 展示）。"""
    out = {}
    for src, fn in STATE_FILES.items():
        st = read_json(os.path.join(BASE, fn))
        got = {}
        for k, key in FIELD_MAP.items():
            v = st.get(key)
            if isinstance(v, int):
                got[k] = v
        if got:
            out[src] = got
    return {"ts": int(time.time()), "sources": out}


def diff(before, after):
    """本轮增量 = 运行后快照 - 运行前快照。负数/缺项一律按 0 或跳过。"""
    out = {}
    b_all = before.get("sources") or {}
    a_all = after.get("sources") or {}
    for src, a in a_all.items():
        b = b_all.get(src) or {}
        d = {}
        for k, v in a.items():
            if k not in b:
                continue
            d[k] = max(0, int(v) - int(b[k]))
        if d:
            out[src] = d
    return out


def last_match(lines, pattern, groups=1):
    rx = re.compile(pattern)
    for line in reversed(lines):
        m = rx.search(line)
        if m:
            return m.groups() if groups > 1 else m.group(1)
    return None


def parse_360zy():
    """360zy 的日志行是单轮的：'完成：入库 2 / 更新 8'。"""
    lines = tail(os.path.join(BASE, "collect_today.log"), 200)
    g = last_match(lines, r"\[360zy\]\s*完成：入库\s*(\d+)\s*/\s*更新\s*(\d+)", 2)
    if g:
        return {"in": int(g[0]), "upd": int(g[1])}
    g = last_match(lines, r"\[360zy\]\s*今日新增/更新\s*(\d+)\s*部")
    if g:
        return {"in": int(g)}
    return {}


def parse_tw():
    """TW 自营线路的单轮值直接写在 run_today_all_cron.log：
    '[2026-11-15 23:42:35] 结束：扫描 391，新增 344，命中已有 30（其中补线 2、换线 28），无官方页 17'
    该行本身就是本轮值（不是累计），但可能是上一轮留下的 —— 超过 40 分钟不认。
    """
    lines = tail(os.path.join(BASE, "run_today_all_cron.log"), 400)
    rx = re.compile(r"\[\s*(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\s*\]\s*"
                    r"结束：扫描\s*(\d+)，新增\s*(\d+)，命中已有\s*(\d+)"
                    r"（其中补线\s*(\d+)、换线\s*(\d+)）")
    now = time.time()
    for line in reversed(lines):
        m = rx.search(line)
        if not m:
            continue
        try:
            t = time.mktime(time.strptime(m.group(1), "%Y-%m-%d %H:%M:%S"))
        except Exception:
            return {}
        if now - t > 2400:
            return {}
        return {"scan": int(m.group(2)), "in": int(m.group(3)),
                "upd": int(m.group(4)),
                "merge": int(m.group(5)) + int(m.group(6)), "skip": 0}
    return {}


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--snapshot", help="只写快照到该路径，不生成记录")
    ap.add_argument("--before", help="运行前快照路径")
    ap.add_argument("--db-added", type=int, default=0)
    ap.add_argument("--sec", type=int, default=0)
    ap.add_argument("--rc", type=int, default=0)
    ap.add_argument("--vod-before", type=int, default=0)
    ap.add_argument("--vod-after", type=int, default=0)
    args = ap.parse_args()

    if args.snapshot:
        snap = snapshot()
        with open(args.snapshot, "w", encoding="utf-8") as f:
            json.dump(snap, f, ensure_ascii=False)
        print("snapshot ok src=%s" % ",".join(sorted(snap["sources"].keys())))
        return

    before = read_json(args.before) if args.before else {}
    src = diff(before, snapshot())

    # 360zy 用日志的单轮值覆盖（其 state 在 --today 模式下不一定落盘）
    s360 = parse_360zy()
    if s360:
        src["360zy"] = s360

    # TW 自营线路：日志里就是单轮值（超 40 分钟不认，避免沿用上一轮）
    stw = parse_tw()
    if stw:
        src["tw"] = stw

    # 「本轮新增」只认各源自己的入库增量（四源 state 差 + TW 日志单轮值）。
    # 不能用 mac_vod 行数差：并发跑别的采集（如 TW 全量 --insert-only）时，
    # 那些行会被算进本轮，实测出现过四源 in 全 0 但行数差 380 的情况。
    added = 0
    for v in src.values():
        if isinstance(v, dict):
            added += int(v.get("in", 0))

    tail_lines = []
    for l in tail(os.path.join(BASE, "run_today_all_cron.log"), 30):
        s = l.strip()
        if not s or "=====" in s or "--- [" in s:
            continue
        # 这几行的数字是 state 累计值，与本页「本轮增量」口径冲突，不进尾部
        if "| 入库" in s or "当前 mac_vod 体积" in s or "断点:" in s:
            continue
        tail_lines.append(s)

    rec = {
        "ts": int(time.time()),
        "time": time.strftime("%Y-%m-%d %H:%M:%S"),
        "added": added,
        "added_db": args.db_added,
        "sec": args.sec,
        "rc": args.rc,
        "vod_before": args.vod_before,
        "vod_after": args.vod_after,
        "sources": src,
        "tail": tail_lines[-8:],
    }

    tmp = LAST + ".tmp"
    with open(tmp, "w", encoding="utf-8") as f:
        json.dump(rec, f, ensure_ascii=False, indent=2)
    os.chmod(tmp, 0o666)
    os.replace(tmp, LAST)

    lines = []
    if os.path.isfile(HIST):
        try:
            with open(HIST, "r", encoding="utf-8", errors="ignore") as f:
                lines = f.read().splitlines()
        except Exception:
            lines = []
    lines.append(json.dumps(rec, ensure_ascii=False))
    lines = lines[-MAX_LINES:]
    tmp2 = HIST + ".tmp"
    with open(tmp2, "w", encoding="utf-8") as f:
        f.write("\n".join(lines) + "\n")
    os.chmod(tmp2, 0o666)
    os.replace(tmp2, HIST)

    print("record ok added=%s db=%s sec=%s src=%s" % (added, args.db_added, args.sec, ",".join(sorted(src.keys()))))


if __name__ == "__main__":
    main()
