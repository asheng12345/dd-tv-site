#!/bin/bash
# 首页板块 · 夸克热搜榜直出（2026-11-13）
#   由 home_rank.php 生成 sections_block.html，供 index.html {include} 直出
#   校验含 dd-sec 才覆盖；覆盖前留 .bak_rank_<时间戳>；失败保留旧文件
set -u

BASE=$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)
. "$BASE/_env.sh"
TPL=$WEB/template/duoduo
OUT=$TPL/html/index/sections_block.html
TMP=/tmp/_sections_rank.html
LOG=$BASE/gen_rank_sections.log
TS=$(/bin/date '+%Y%m%d_%H%M%S')

$DOCKER exec "$PHP_C" php /var/www/html/home_rank.php html > "$TMP" 2>/dev/null

if [ -s "$TMP" ] && /bin/grep -q 'dd-sec' "$TMP" && /bin/grep -q 'dd-card' "$TMP"; then
    CNT=$(/bin/grep -o 'dd-card' "$TMP" | /usr/bin/wc -l)
    /bin/cp -f "$OUT" "$TPL/html/index/sections_block.html.bak_rank_$TS"
    /bin/cp -f "$TMP" "$OUT"
    /bin/chown www-data:www-data "$OUT"
    /bin/chmod 644 "$OUT"
    echo "[$(/bin/date '+%F %T')] sections_block 更新 $(/usr/bin/wc -c < "$OUT") bytes / $CNT 卡片" >> "$LOG"
else
    echo "[$(/bin/date '+%F %T')] !! home_rank 生成失败，保留旧 sections_block" >> "$LOG"
    exit 1
fi

/bin/rm -f "$TMP"
