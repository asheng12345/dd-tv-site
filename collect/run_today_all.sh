#!/bin/bash
# ============================================================
# run_today_all.sh —— 全线路「今日更新」统一调度入口
# 由 crontab 每小时 :20 触发；4 个资源源一次跑完，末尾按需清搜索缓存。
#
#   2026-11-06 线路精简：只保留 360zy / 电影天堂 / 暴风 / 西瓜 四源，
#   其余（lz / yaya / bdzy / ffzy / yyzy / modu / 官采 / BB蓝光）已停用，
#   相关 crontab 行已注释为 #TRIM4_20261106。
#
#   360zy (360资源)   -> collect_today.py --today --only 360zy
#   dytt  (电影天堂)   -> collect_newlines.py --source dytt
#   bfzy  (暴风资源)   -> collect_bfzy.py --hours H
#   xgzy  (西瓜资源)   -> collect_xgzy.py --hours H
#
# 安全：flock 防并发 / nice 19 + ionice c3 / 各子脚本自带内存守卫与时长上限。
# 各子脚本沿用自己已验证的入库与并线逻辑，本脚本只做编排，不写数据库。
# ============================================================
set -u

BASE=$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)
. "$BASE/_env.sh"
LOG=$BASE/run_today_all_cron.log
LOCK=/tmp/run_today_all.lock
cd "$BASE" || exit 1

exec 9>"$LOCK" || exit 1
/usr/bin/flock -n 9 || {
    echo "[$(/bin/date '+%F %T')] 已有实例在运行，本轮跳过" >> "$LOG"
    exit 0
}

# 当日 00:00 至当前小时的窗口（与 collect_today.py --today 的取法一致）
# NIGHT_20261106: 白天调度已停用，改由 02:00 run_night_all.sh 统一编排。
# 常量 26 = 过去一整天全部更新，避免 H=小时+1 造成多数小时空转。
H=26

count_vod() {
    $DOCKER exec "$DB_C" mysql -u"$DB_U" -p"$DB_P" -N -B "$DB_N" \
        -e "SELECT COUNT(*) FROM mac_vod;" 2>/dev/null | /usr/bin/tr -d '\r' | /usr/bin/head -1
}
BEFORE=$(count_vod)

echo "[$(/bin/date '+%F %T')] ===== 四源今日更新启动 (h=$H, mac_vod=$BEFORE) =====" >> "$LOG"

run_step() {
    local tag="$1"; shift
    echo "[$(/bin/date '+%F %T')] --- [$tag] 开始" >> "$LOG"
    /usr/bin/nice -n 19 /usr/bin/ionice -c3 "$@" >> "$LOG" 2>&1
    local rc=$?
    echo "[$(/bin/date '+%F %T')] --- [$tag] 结束 rc=$rc" >> "$LOG"
}

run_step "360zy 360资源"  $PY "$BASE/collect_today.py" --hours "$H" --only 360zy
run_step "dytt 电影天堂"  $PY "$BASE/collect_newlines.py" --source dytt --hours "$H" --max-minutes 8
run_step "bfzy 暴风资源"  $PY "$BASE/collect_bfzy.py" --hours "$H" --max-pages 200
run_step "xgzy 西瓜资源"  /usr/bin/flock -n /tmp/collect_xgzy.lock $PY "$BASE/collect_xgzy.py" --hours "$H" --max-pages 200

# ---- 阶段 5：自营线路（天微 TW）增量 ----
# TW 是站内唯一的「自营线路」，源站按 vod_time 过滤，--since 3 有冗余可容忍连续 2 轮失败。
# 全量导入（/tmp/collect_tw_full.lock）期间跳过，避免与全量抢 MyISAM 表锁。
if ! /usr/bin/flock -n /tmp/collect_tw_full.lock -c true 2>/dev/null; then
    echo "[$(/bin/date '+%F %T')] TW 全量导入进行中，本轮跳过 TW 增量" >> "$LOG"
else
    run_step "tw 自营线路" /usr/bin/flock -n /tmp/collect_tw_incr.lock $PY "$BASE/collect_tw.py" --since 3
fi

# 搜索缓存只保存「搜索词 -> ID 列表」：老片更新集数不影响它，只有新片入库才需要清。
# 因此按本轮 mac_vod 行数差精确判断，避免每小时无条件清缓存导致搜索反复变 7 秒慢查。
AFTER=$(count_vod)
if [ -n "$BEFORE" ] && [ -n "$AFTER" ] && [ "$AFTER" -gt "$BEFORE" ] 2>/dev/null; then
    FORCE_CLEAR=1 /bin/bash "$BASE/clear_search_cache.sh" >> "$BASE/clear_search_cache.log" 2>&1
    echo "[$(/bin/date '+%F %T')] 本轮新增 $((AFTER - BEFORE)) 部，已清搜索缓存" >> "$LOG"
else
    echo "[$(/bin/date '+%F %T')] 本轮无新片入库（$BEFORE -> ${AFTER:-?}），跳过清缓存" >> "$LOG"
fi

echo "[$(/bin/date '+%F %T')] ===== 四源今日更新结束 =====" >> "$LOG"

# 写入状态页用的标记文件（web 根，php 容器可读）
WEB="$WEB"
/bin/date +%s | /usr/bin/tee "$WEB/_st_today.ts" >/dev/null 2>&1 || true
for f in refresh_lines_cron; do
    p="$BASE"/$f.log
    if [ -f "$p" ]; then
        /usr/bin/stat -c %Y "$p" | /usr/bin/tee "$WEB/_st_$f.ts" >/dev/null 2>&1 || true
    fi
done

exit 0
