#!/bin/bash
# ============================================================
# run_collect_flag.sh —— 消费后台「调度任务」写入的排队标记
#
# 链路：cron 每小时请求 api.php/timming/index?name=collect_today_all&k=<token>
#       → api Timming 写 maccms10/_dd_run_collect.flag
#       → 本脚本每分钟检查 → 跑 run_today_all.sh → 写运行记录 JSON
#
# 红线：
#   1. 先探测 /tmp/run_today_all.lock：有采集在跑就保留标记等下一分钟，不丢触发。
#   2. 不在调用前持 run_today_all.lock —— run_today_all.sh 自己会抢，预持会导致它自杀。
#   3. 标记超过 30 分钟视为过期，丢弃，避免深夜积压后突跑。
#   4. 运行前后各做一次 state 快照，增量取差 —— 采集脚本汇总行打印的是累计值。
#   5. 天微 TW 全量导入（/tmp/collect_tw_full.lock）在跑时同样顺延，避免抢 MyISAM 表锁。
# ============================================================
set -u

BASE=$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)
. "$BASE/_env.sh"
FLAG=$WEB/_dd_run_collect.flag
LOG=$BASE/run_collect_flag.log
SNAP=/tmp/_dd_coll_snap_before.json

[ -f "$FLAG" ] || exit 0

AGE=$(( $(/bin/date +%s) - $(/usr/bin/stat -c %Y "$FLAG" 2>/dev/null || echo 0) ))
if [ "$AGE" -gt 1800 ]; then
    echo "[$(/bin/date '+%F %T')] 标记过期 ${AGE}s，丢弃" >> "$LOG"
    rm -f "$FLAG"
    exit 0
fi

# 已有采集在跑 → 保留标记，下一分钟再来
if ! /usr/bin/flock -n /tmp/run_today_all.lock -c true 2>/dev/null; then
    exit 0
fi

# 天微 TW 全量导入在跑 → 同样顺延。
# 历史教训（2026-11-13）：TW 全量期间跑四源采集会抢 MyISAM 表锁，
# 当时是靠临时注释 `20 * * run_today_all.sh` 规避的；现在自动判断。
if ! /usr/bin/flock -n /tmp/collect_tw_full.lock -c true 2>/dev/null; then
    echo "[$(/bin/date '+%F %T')] TW 全量导入进行中，本轮顺延" >> "$LOG"
    exit 0
fi

rm -f "$FLAG"

count_vod() {
    $DOCKER exec "$DB_C" mysql -u"$DB_U" -p"$DB_P" -N -B "$DB_N" \
        -e "SELECT COUNT(*) FROM mac_vod;" 2>/dev/null | /usr/bin/tr -d '\r' | /usr/bin/head -1
}

BEFORE=$(count_vod)
T0=$(/bin/date +%s)

rm -f "$SNAP"
[ -x "$PY" ] && "$PY" "$BASE/collect_run_record.py" --snapshot "$SNAP" >/dev/null 2>&1

echo "[$(/bin/date '+%F %T')] 后台调度触发采集开始 (mac_vod=$BEFORE)" >> "$LOG"

cd "$BASE" || exit 1
/usr/bin/nice -n 19 /usr/bin/ionice -c3 /bin/bash "$BASE/run_today_all.sh" >> "$LOG" 2>&1
RC=$?

SEC=$(( $(/bin/date +%s) - T0 ))
AFTER=$(count_vod)
DBD=$(( ${AFTER:-0} - ${BEFORE:-0} ))
[ "$DBD" -lt 0 ] && DBD=0

echo "[$(/bin/date '+%F %T')] 采集结束 rc=$RC 站点增量=$DBD 耗时=${SEC}s" >> "$LOG"

if [ -x "$PY" ]; then
    "$PY" "$BASE/collect_run_record.py" \
        --db-added "${DBD:-0}" --sec "$SEC" --rc "$RC" \
        --vod-before "${BEFORE:-0}" --vod-after "${AFTER:-0}" \
        --before "$SNAP" >> "$LOG" 2>&1 || true
    rm -f "$SNAP"
fi

exit 0
