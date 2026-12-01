#!/bin/bash
# 内存巡检看门狗（cron 每 5 分钟）
# - 记录可用内存 / swap / load 到 mem_watch.log
# - 可用内存 < 100MB：告警，并主动停掉已知批量脚本（含凌晨补集 refresh_all_lines.py，均幂等可续跑），防止整机假死
LOG="$BASE"/mem_watch.log
TS=$(date '+%Y-%m-%d %H:%M:%S')
AVAIL=$(awk '/MemAvailable/{print int($2/1024)}' /proc/meminfo)
SWAPF=$(awk '/SwapFree/{print int($2/1024)}' /proc/meminfo)
LOAD=$(cut -d' ' -f1-3 /proc/loadavg)
echo "[$TS] avail=${AVAIL}MB swapfree=${SWAPF}MB load=${LOAD}" >> "$LOG"

if [ "$AVAIL" -lt 100 ]; then
  echo "[$TS] WARN 可用内存 ${AVAIL}MB < 100MB → 主动停止批量脚本" >> "$LOG"
  pkill -f 'add_guanci_line.py' 2>/dev/null
  pkill -f 'add_bbblue_line.py' 2>/dev/null
  pkill -f 'refresh_all_lines.py' 2>/dev/null
  echo "[$TS] 已发送 SIGTERM 给批量脚本（如仍在跑会自行保存进度）" >> "$LOG"
fi

# 日志只保留最近 3000 行，避免无限增长
tail -n 3000 "$LOG" > "$LOG.tmp" 2>/dev/null && mv "$LOG.tmp" "$LOG" 2>/dev/null
