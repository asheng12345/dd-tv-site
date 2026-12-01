#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""mac_vod_sidx 增量同步：让新入库 / 变动的影片及时进入搜索索引表。

用法
  python3 sync_vod_sidx.py                # 增量（新片 + 近 2 小时变动）
  python3 sync_vod_sidx.py --full         # 全量重建（按 vod_id 区间分批）
  python3 sync_vod_sidx.py --purge        # 清理 sidx 里已从 mac_vod 删除的 id（较慢）
  python3 sync_vod_sidx.py --stats

调度：接在 run_night_all.sh 阶段 2.5，以及采集脚本之后。
表不存在时静默退出（返回 0），不阻塞主流程。
"""
import dd_config as _cfg
import os
import sys
import json
import time
import subprocess
from datetime import datetime

BASE = _cfg.BASE_DIR
DOCKER_DB = _cfg.DOCKER_DB
DB_USER = _cfg.DB_USER
DB_NAME = _cfg.DB_NAME
STATE_FILE = os.path.join(BASE, "sync_vod_sidx_state.json")
LOG_FILE = os.path.join(BASE, "sync_vod_sidx.log")
DB_PASS = _cfg.DB_PASS
STEP = 20000


def log(msg):
    line = "[%s] %s" % (datetime.now().strftime("%Y-%m-%d %H:%M:%S"), msg)
    print(line, flush=True)
    try:
        with open(LOG_FILE, "a", encoding="utf-8") as f:
            f.write(line + "\n")
    except Exception:
        pass


def mysql(sql, timeout=600):
    cmd = ["sudo", "docker", "exec", "-i", DOCKER_DB, "mysql",
           "-u" + DB_USER, "-p" + DB_PASS, "--default-character-set=utf8", "-N", "-B", DB_NAME]
    p = subprocess.run(cmd, input=sql.encode("utf-8"), capture_output=True, timeout=timeout)
    if p.returncode != 0:
        err = p.stderr.decode("utf-8", "replace")
        hits = [l.strip() for l in err.splitlines() if "ERROR" in l.upper()]
        raise RuntimeError("MySQL: " + (hits[0] if hits else err[:300]))
    return p.stdout.decode("utf-8", "replace")


def load_state():
    try:
        with open(STATE_FILE, "r", encoding="utf-8") as f:
            return json.load(f)
    except Exception:
        return {"last_max": 0, "last_time": 0, "last_run": ""}


def save_state(st):
    st["last_run"] = datetime.now().strftime("%Y-%m-%d %H:%M:%S")
    tmp = STATE_FILE + ".tmp"
    with open(tmp, "w", encoding="utf-8") as f:
        json.dump(st, f, ensure_ascii=False, indent=2)
    os.replace(tmp, STATE_FILE)


def table_exists():
    try:
        out = mysql("SHOW TABLES LIKE 'mac_vod_sidx';").strip()
        return out == "mac_vod_sidx"
    except Exception:
        return False


COLS = "(vod_id,vod_status,vod_recycle_time,vod_name,vod_en,vod_sub)"
SEL = ("SELECT vod_id, IFNULL(vod_status,0), IFNULL(vod_recycle_time,0), "
       "IFNULL(vod_name,''), IFNULL(vod_en,''), IFNULL(vod_sub,'') FROM mac_vod ")


def sync_incr(st):
    last_max = int(st.get("last_max") or 0)
    last_t = int(st.get("last_time") or 0)
    now = int(time.time())
    win_start = max(last_t - 600, 0) if last_t else now - 7200   # 回看 10 分钟防漏

    n_new = 0
    cur = last_max
    while True:
        row = mysql("SELECT IFNULL(MAX(vod_id),0) FROM mac_vod WHERE vod_id > %d;" % cur).strip()
        top = int(row or 0)
        if top <= cur:
            break
        end = min(cur + STEP, top)
        sql = ("REPLACE INTO mac_vod_sidx %s %s WHERE vod_id BETWEEN %d AND %d;" %
               (COLS, SEL, cur + 1, end))
        mysql(sql, timeout=300)
        n_new += 1
        cur = end
        if cur >= top:
            break
        time.sleep(0.3)

    sql2 = ("REPLACE INTO mac_vod_sidx %s %s WHERE vod_time >= %d;" % (COLS, SEL, win_start))
    mysql(sql2, timeout=600)

    # 漂移修复：状态/改名不一定会动 vod_time（比如手动改 status、同名去重下架），
    # 增量窗口抓不到，会留下「搜得到但点进去 404」的鬼片。这里按主键 join 兜一遍。
    try:
        drifted = mysql(
            "SELECT COUNT(*) FROM mac_vod_sidx s JOIN mac_vod v ON v.vod_id=s.vod_id "
            "WHERE s.vod_status<>IFNULL(v.vod_status,0) OR s.vod_name<>IFNULL(v.vod_name,'');").strip()
        if drifted and drifted != "0":
            mysql("REPLACE INTO mac_vod_sidx %s SELECT v.vod_id, IFNULL(v.vod_status,0), "
                  "IFNULL(v.vod_recycle_time,0), IFNULL(v.vod_name,''), IFNULL(v.vod_en,''), "
                  "IFNULL(v.vod_sub,'') FROM mac_vod v JOIN mac_vod_sidx s ON s.vod_id=v.vod_id "
                  "WHERE s.vod_status<>IFNULL(v.vod_status,0) OR s.vod_name<>IFNULL(v.vod_name,'');"
                  % COLS, timeout=900)
            log("漂移修复：%s 行状态/名称与主表不一致，已刷新" % drifted)
        # 反方向：在架但窄表缺失（采集脚本写死过 id 时会出现）
        miss = mysql("SELECT COUNT(*) FROM mac_vod v LEFT JOIN mac_vod_sidx s ON s.vod_id=v.vod_id "
                     "WHERE v.vod_status=1 AND s.vod_id IS NULL;").strip()
        if miss and miss != "0":
            mysql("INSERT INTO mac_vod_sidx %s SELECT v.vod_id, IFNULL(v.vod_status,0), "
                  "IFNULL(v.vod_recycle_time,0), IFNULL(v.vod_name,''), IFNULL(v.vod_en,''), "
                  "IFNULL(v.vod_sub,'') FROM mac_vod v LEFT JOIN mac_vod_sidx s ON s.vod_id=v.vod_id "
                  "WHERE v.vod_status=1 AND s.vod_id IS NULL;" % COLS, timeout=900)
            log("补齐缺失：%s 部在架影片补进搜索索引" % miss)
    except Exception as e:
        log("漂移修复跳过（不影响主流程）：%s" % e)

    tot = mysql("SELECT COUNT(*) FROM mac_vod_sidx;").strip()
    st["last_max"] = cur
    st["last_time"] = now
    save_state(st)
    log("增量完成：新片批 %d，变动窗口 %s 起，sidx 共 %s 行" %
        (n_new, datetime.fromtimestamp(win_start).strftime("%m-%d %H:%M"), tot))


def sync_full(st):
    lo, hi = [int(x) for x in mysql(
        "SELECT CONCAT(IFNULL(MIN(vod_id),0),' ',IFNULL(MAX(vod_id),0)) FROM mac_vod;").strip().split()]
    cur = lo
    n = 0
    while cur <= hi:
        end = cur + STEP - 1
        mysql("REPLACE INTO mac_vod_sidx %s %s WHERE vod_id BETWEEN %d AND %d;" %
              (COLS, SEL, cur, end), timeout=600)
        n += 1
        cur = end + 1
        time.sleep(0.3)
    src = mysql("SELECT COUNT(*) FROM mac_vod;").strip()
    dst = mysql("SELECT COUNT(*) FROM mac_vod_sidx;").strip()
    st["last_max"] = hi
    st["last_time"] = int(time.time())
    save_state(st)
    log("全量重建完成：%d 批，mac_vod=%s sidx=%s" % (n, src, dst))


def purge(st):
    n = mysql("SELECT COUNT(*) FROM mac_vod_sidx s LEFT JOIN mac_vod v ON v.vod_id=s.vod_id "
              "WHERE v.vod_id IS NULL;").strip()
    log("待清理孤立 id：%s 条（--purge 需要全表比对，耗时较长，本次仅统计）" % n)
    if "--force" in sys.argv and n and n != "0":
        mysql("DELETE s FROM mac_vod_sidx s LEFT JOIN mac_vod v ON v.vod_id=s.vod_id "
              "WHERE v.vod_id IS NULL;", timeout=1800)
        log("已清理孤立 id")


def main():
    st = load_state()
    if "--stats" in sys.argv:
        print(json.dumps(st, ensure_ascii=False, indent=2))
        return 0
    if not table_exists():
        log("mac_vod_sidx 不存在，跳过（搜索仍走原表，无影响）")
        return 0
    if "--full" in sys.argv:
        sync_full(st)
    elif "--purge" in sys.argv:
        purge(st)
    else:
        sync_incr(st)
    return 0


if __name__ == "__main__":
    try:
        sys.exit(main())
    except Exception as e:
        log("FATAL: %s" % e)
        sys.exit(1)
