#!/bin/bash
# ============================================================
# clear_search_cache.sh —— 清空 maccms 前台搜索结果缓存 + appapi 缓存
# ============================================================
# 背景：
#   maccms10 前台搜索走 mac_vod_search 的"搜索结果 ID 缓存"
#   （VodSearch::getResultIdList，缓存命中直接返回 ID 列表、不查库）。
#   新片 ID 追加 + 过期清理只在 maccms 官方采集入库流程里触发
#   （Collect.php -> checkAndUpdateTopResults -> clearOldResult）。
#   本站所有采集脚本都是直写 SQL 绕过该流程，导致搜索缓存永久冻结在
#   首次快照 —— 新入库的影片搜不到（如 YY资源 的"斗破苍穹"）。
#
# 做法：
#   采集跑完后调用本脚本。若"近 WIN 小时新增影片数 >= TH"，说明库里有新片，
#   现有缓存必然陈旧 -> 清空。搜索下次走实时查库并自动重建缓存。
#   每次真正清空 mac_vod_search 时，同步清空 appapi 缓存目录（见下方函数）。
#
# 代价：
#   清空后每个被搜过的词首次搜索需实时查库（约 7 秒 / 31 万行全表扫描），
#   之后命中缓存约 0.5 秒。
#
# 阈值作用：
#   collect_today 每小时跑但入库 0 部（只并线），不应触发清缓存，
#   否则用户整晚反复遇到 7 秒慢搜索。
# ============================================================

set -u

WIN=${WIN_OVERRIDE:-6}     # 统计窗口（小时）
TH=${TH_OVERRIDE:-5}      # 阈值：窗口内新增影片数 >= TH 才清缓存

now() { /bin/date '+%F %T'; }

q() {
    $DOCKER exec "$DB_C" mysql -u"$DB_U" -p"$DB_P" -N -B "$DB_N" \
        --default-character-set=utf8mb4 -e "$1" 2>/dev/null | /usr/bin/tr -d '\r'
}

# ---- appapi 接口层缓存清理（2026-11-07 修正）----
# 缓存文件名是 md5(key).cache（32 位十六进制、无任何可读前缀），
# 旧版用 find -name 'search_v3_*' -o -name 'sugg_v3_*' 匹配，永远命中 0 个，
# 是空操作；且它被放在脚本末尾，而 FORCE_CLEAR 分支在中途 exit 0，根本跑不到。
# 修法：按实际文件名全清该目录的 *.cache（此目录专用于 appapi 缓存，安全），
# 并分别在「真正执行了 DELETE」的两个分支里调用，保证 FORCE_CLEAR 也生效。
clear_appapi_cache() {
    local APPAPI_CACHE="$WEB/appapi/cache"
    [ -d "$APPAPI_CACHE" ] || return 0
    local n
    n=$(find "$APPAPI_CACHE" -maxdepth 1 -type f -name '*.cache' 2>/dev/null | wc -l)
    find "$APPAPI_CACHE" -maxdepth 1 -type f -name '*.cache' -delete 2>/dev/null
    echo "[$(now)] appapi 缓存已清 ${n} 个 .cache 文件"
}

# 编排脚本 run_today_all.sh 专用：本轮确有新片入库时强制清空。
# 上面的阈值统计用的是源站 vod_time，老片补录 / 源站旧时间戳会落在窗口外导致漏清；
# 由调用方按 mac_vod 行数差判断后传 FORCE_CLEAR=1，语义更准也避免每小时误清。
if [ "${FORCE_CLEAR:-0}" = "1" ]; then
    before=$(q "SELECT COUNT(*) FROM mac_vod_search;")
    q "DELETE FROM mac_vod_search;"
    after=$(q "SELECT COUNT(*) FROM mac_vod_search;")
    echo "[$(now)] FORCE：本轮有新片入库，已清空搜索缓存（${before:-?} -> ${after:-0} 行）"
    clear_appapi_cache
    exit 0
fi

cnt=$(q "SELECT COUNT(*) FROM mac_vod WHERE vod_time >= UNIX_TIMESTAMP(NOW() - INTERVAL ${WIN} HOUR);")
if [ -z "$cnt" ]; then
    echo "[$(now)] 查询新增影片数失败（DB 不可达？），跳过清缓存"
    exit 0
fi

if ! [ "$cnt" -ge "$TH" ] 2>/dev/null; then
    echo "[$(now)] 近 ${WIN}h 新增 ${cnt} 部 < ${TH}，缓存无陈旧风险，跳过"
    exit 0
fi

before=$(q "SELECT COUNT(*) FROM mac_vod_search;")
q "DELETE FROM mac_vod_search;"
after=$(q "SELECT COUNT(*) FROM mac_vod_search;")

echo "[$(now)] 近 ${WIN}h 新增 ${cnt} 部 >= ${TH}，已清空搜索缓存 mac_vod_search（${before:-?} -> ${after:-0} 行）"
clear_appapi_cache
exit 0
