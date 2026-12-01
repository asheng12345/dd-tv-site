#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""把 mac_vod_hit 里的播放增量差分回写到 mac_vod.vod_hits。

设计
  - appapi 的 ?a=hit 只写独立 InnoDB 小表 mac_vod_hit（不碰 MyISAM 的 mac_vod，避免表级写锁拖慢搜索）
  - 本脚本每小时跑一次，把 cnt - synced 的差额累加进 mac_vod.vod_hits，再把 synced 对齐到 cnt
  - 小批（默认 200 条）+ sleep，绝不整表扫；MyISAM 写锁只在单行 UPDATE 期间持有

用法
  python3 sync_vod_hits.py            # 增量回写
  python3 sync_vod_hits.py --stats    # 只看统计
  python3 sync_vod_hits.py --dry      # 只打印不写库
"""
import dd_config as _cfg
import os
import subprocess
import sys
import time
from datetime import datetime

BASE = _cfg.BASE_DIR
DOCKER_DB = _cfg.DOCKER_DB
DB_USER = _cfg.DB_USER
DB_NAME = _cfg.DB_NAME
LOG_FILE = os.path.join(BASE, "sync_vod_hits.log")
DB_PASS = _cfg.DB_PASS
BATCH = 200
SLEEP = 0.15


def log(msg):
    line = "[%s] %s" % (datetime.now().strftime("%Y-%m-%d %H:%M:%S"), msg)
    print(line, flush=True)
    try:
        with open(LOG_FILE, "a", encoding="utf-8") as f:
            f.write(line + "\n")
    except Exception:
        pass


def mysql(sql, timeout=120):
    cmd = ["nice", "-n", "19", "sudo", "docker", "exec", "-i", DOCKER_DB, "mysql",
           "-u" + DB_USER, "-p" + DB_PASS, "--default-character-set=utf8", "-N", "-B", DB_NAME]
    try:
        p = subprocess.run(cmd, input=sql.encode("utf-8"), stdout=subprocess.PIPE,
                           stderr=subprocess.PIPE, timeout=timeout)
        if p.returncode != 0:
            log("SQL 失败: %s" % p.stderr.decode("utf-8", "ignore")[:300])
            return ""
        return p.stdout.decode("utf-8", "ignore").strip()
    except subprocess.TimeoutExpired:
        log("SQL 超时")
        return ""


def rows(sql):
    out = []
    for line in mysql(sql).splitlines():
        if not line.strip():
            continue
        out.append(line.split("\t"))
    return out


def stats():
    r = rows("SELECT COUNT(*) FROM mac_vod_hit") or [["0"]]
    pend = rows("SELECT COUNT(*) FROM mac_vod_hit WHERE cnt > synced") or [["0"]]
    top = rows("SELECT vod_id, cnt, synced FROM mac_vod_hit ORDER BY cnt DESC LIMIT 8")
    log("表内影片数=%s  待回写=%s" % (r[0][0], pend[0][0]))
    for t in top:
        log("   vod_id=%s cnt=%s synced=%s" % (t[0], t[1], t[2]))


def main():
    dry = "--dry" in sys.argv
    if "--stats" in sys.argv:
        stats()
        return 0

    total = 0
    rounds = 0
    while True:
        batch = rows(
            "SELECT vod_id, cnt, synced FROM mac_vod_hit WHERE cnt > synced "
            "ORDER BY cnt - synced DESC LIMIT %d" % BATCH)
        if not batch:
            break

        for vod_id, cnt, synced in batch:
            diff = int(cnt) - int(synced)
            if diff <= 0:
                continue
            if dry:
                log("[dry] vod_id=%s +%s" % (vod_id, diff))
                continue
            # 两条语句一次提交：先加热度，再对齐已同步水位
            mysql(
                "UPDATE mac_vod SET vod_hits = vod_hits + %d WHERE vod_id = %d;\n"
                "UPDATE mac_vod_hit SET synced = %d WHERE vod_id = %d AND synced < %d;\n"
                % (diff, int(vod_id), int(cnt), int(vod_id), int(cnt)))
            total += diff
        rounds += 1
        if rounds >= 20:          # 单次最多 4000 条，剩下的留给下一小时
            log("达到单次上限，剩余留待下一轮")
            break
        time.sleep(SLEEP)

    if total or rounds:
        log("本轮回写 %d 次播放，涉及 %d 批" % (total, rounds))
    return 0


if __name__ == "__main__":
    sys.exit(main())
