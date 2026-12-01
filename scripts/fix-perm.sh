#!/usr/bin/env bash
# 权限修复：容器内 PHP 以 www-data(1000) 运行，宿主目录属主不对就会 500
set -euo pipefail
cd "$(dirname "$0")/.."

WEB="web"
DIRS="runtime upload application/data application/extra appapi/data appapi/cache static/imgcache"

for d in $DIRS; do mkdir -p "$WEB/$d" 2>/dev/null || true; done

if [ "$(uname -s)" = "Linux" ]; then
  sudo chown -R 1000:1000 $WEB
  for d in $DIRS; do sudo chmod -R 775 "$WEB/$d" || true; done
  echo "[+] 已修正 $WEB 属主为 1000:1000"
else
  for d in $DIRS; do chmod -R a+rwX "$WEB/$d" 2>/dev/null || true; done
  echo "[+] 已放开 $WEB 运行目录权限（非 Linux，跳过 chown）"
fi

docker restart dd-tv-php >/dev/null 2>&1 && echo "[+] 已重启 PHP 容器（清 opcache）" || true
