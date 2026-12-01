#!/bin/bash
# ============================================================
# run_night_all.sh —— 四源采集「夜间统一编排」（2026-11-06 A+B 方案）
# 由 crontab 每天 02:00 触发；白天 run_today_all.sh 已停用。
#
#   阶段 0：四源轻量增量（--hours 26，覆盖过去一整天全部更新，不随钟点漂移）
#   阶段 1：backfill_lines.py 全量并线补全（映射 + 小批 UPDATE，自带断点跨夜续跑）
#   阶段 2：仅当 mac_vod 行数变化（有新片入库）→ 清搜索缓存（红线）
#
# 安全：flock 全局锁 / nice 19 + ionice c3 / 各子脚本自带内存守卫与时长上限
#       / 单次窗口上限约 110 分钟 / 与 trim_dead_lines.py 互斥
# ============================================================
set -u

BASE=$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)
. "$BASE/_env.sh"
LOG=$BASE/run_night_all_cron.log
LOCK=/tmp/run_night_all.lock
TRIM_LOCK=/tmp/trim_dead.lock
NIGHT_H=26
BACKFILL_MINUTES=90

cd "$BASE" || exit 1

exec 9>"$LOCK" || exit 1
/usr/bin/flock -n 9 || {
    echo "[$(/bin/date '+%F %T')] 已有夜间实例在运行，本轮跳过" >> "$LOG"
    exit 0
}

# 与 11-07 01:00 的一次性 trim_dead_lines.py 互斥：内存只有 2GB，不能并发跑大表任务
if ! /usr/bin/flock -n "$TRIM_LOCK" -c true 2>/dev/null; then
    echo "[$(/bin/date '+%F %T')] trim_dead_lines.py 仍在运行，本轮夜间任务让路（断点保留，次日续跑）" >> "$LOG"
    exit 0
fi

# 与「今晚全量长跑」互斥：backfill 正在翻页时，阶段 0 增量采集会与它抢 MyISAM 表锁，
# 反而拖慢并线甚至触发 180s 超时。长跑脚本会自己收尾跑增量 + 清缓存。
if ! /usr/bin/flock -n /tmp/backfill_lines.lock -c true 2>/dev/null; then
    echo "[$(/bin/date '+%F %T')] backfill 长跑进行中，本轮夜间任务让路（增量与清缓存由长跑脚本收尾）" >> "$LOG"
    exit 0
fi

# 与「同名重复片合并」互斥（2026-11-06）：merge_dups.py 成批 UPDATE/DELETE mac_vod，
# 与采集/并线抢 MyISAM 表锁；而且它要求执行窗口内没有写入，否则会漏拷期间新增的行。
# 合并优先，本轮夜间任务整体让路，次日 02:00 照常。
if ! /usr/bin/flock -n /tmp/merge_dups.lock -c true 2>/dev/null; then
    echo "[$(/bin/date '+%F %T')] merge_dups 合并进行中，本轮夜间任务让路（次日 02:00 照常）" >> "$LOG"
    exit 0
fi

count_vod() {
    $DOCKER exec "$DB_C" mysql -u"$DB_U" -p"$DB_P" -N -B "$DB_N" \
        -e "SELECT COUNT(*) FROM mac_vod;" 2>/dev/null | /usr/bin/tr -d '\r' | /usr/bin/head -1
}
BEFORE=$(count_vod)

echo "[$(/bin/date '+%F %T')] ===== 夜间四源任务启动 (h=$NIGHT_H, mac_vod=$BEFORE) =====" >> "$LOG"

run_step() {
    local tag="$1"; shift
    echo "[$(/bin/date '+%F %T')] --- [$tag] 开始" >> "$LOG"
    /usr/bin/nice -n 19 /usr/bin/ionice -c3 "$@" >> "$LOG" 2>&1
    local rc=$?
    echo "[$(/bin/date '+%F %T')] --- [$tag] 结束 rc=$rc" >> "$LOG"
}

# ---- 阶段 0：四源轻量增量 ----
run_step "0.1 360zy 今日更新"  $PY "$BASE/collect_today.py" --only 360zy --hours "$NIGHT_H"
run_step "0.2 360zy 全量续采"  /usr/bin/flock -n /tmp/collect_360zy.lock $PY "$BASE/collect_360zy.py" --max-pages 20
run_step "0.3 dytt 电影天堂"   /usr/bin/flock -n /tmp/collect_newlines.lock $PY "$BASE/collect_newlines.py" --source dytt --hours "$NIGHT_H" --max-minutes 10
run_step "0.4 bfzy 暴风资源"   $PY "$BASE/collect_bfzy.py" --hours "$NIGHT_H" --max-pages 200
run_step "0.5 xgzy 西瓜资源"   /usr/bin/flock -n /tmp/collect_xgzy.lock $PY "$BASE/collect_xgzy.py" --hours "$NIGHT_H" --max-pages 200

# 0.6 自营线路（天微 TW）兜底：白天每小时跑 --since 3，漏采的在这里一次性补齐全天。
#     全量导入（/tmp/collect_tw_full.lock）期间跳过。
if ! /usr/bin/flock -n /tmp/collect_tw_full.lock -c true 2>/dev/null; then
    echo "[$(/bin/date '+%F %T')] TW 全量导入进行中，本轮跳过 TW 兜底" >> "$LOG"
else
    run_step "0.6 tw 自营线路" /usr/bin/flock -n /tmp/collect_tw_incr.lock $PY "$BASE/collect_tw.py" --since 26
fi

# ---- 阶段 1：全量并线补全（跨夜断点续跑）----
run_step "1 backfill 四源并线" $PY "$BASE/backfill_lines.py" \
    --sources xgzy,bfzy,dytt,360zy \
    --max-minutes "$BACKFILL_MINUTES" \
    --tail-pages 40

# ---- 阶段 1.5：同步搜索索引表 mac_vod_sidx（方案 A；表不存在时脚本自己静默跳过）----
run_step "1.5 同步搜索索引" $PY "$BASE/sync_vod_sidx.py"

# ---- 阶段 2：搜索缓存（红线：采集后必清，但仅在本轮确有新片时）----
AFTER=$(count_vod)
if [ -n "$BEFORE" ] && [ -n "$AFTER" ] && [ "$AFTER" -gt "$BEFORE" ] 2>/dev/null; then
    FORCE_CLEAR=1 /bin/bash "$BASE/clear_search_cache.sh" >> "$BASE/clear_search_cache.log" 2>&1
    echo "[$(/bin/date '+%F %T')] 本轮新增 $((AFTER - BEFORE)) 部，已清搜索缓存" >> "$LOG"
else
    echo "[$(/bin/date '+%F %T')] 本轮无新片入库（$BEFORE -> ${AFTER:-?}，并线只改老片），跳过清缓存" >> "$LOG"
fi

echo "[$(/bin/date '+%F %T')] ===== 夜间四源任务结束 =====" >> "$LOG"

# 状态页标记（web 根，php 容器可读）
WEB="$WEB"
/bin/date +%s | /usr/bin/tee "$WEB/_st_today.ts" >/dev/null 2>&1 || true
for f in run_night_all_cron backfill_lines collect_bfzy collect_xgzy; do
    p="$BASE"/$f.log
    if [ -f "$p" ]; then
        /usr/bin/stat -c %Y "$p" | /usr/bin/tee "$WEB/_st_${f}.ts" >/dev/null 2>&1 || true
    fi
done

# ---- 阶段 3：首页轮播海报（腾讯首页轮播位 → 本地 webp；每周日一次，失败不影响主流程）----
if [ "$(/bin/date +%u)" = "7" ]; then
    run_step "3 首页轮播海报(腾讯)" $PY "$BASE/sync_hero_tx.py"
fi

run_step "3.1 首页板块直出(夸克热搜)" /bin/bash "$BASE/gen_rank_sections.sh"

exit 0
