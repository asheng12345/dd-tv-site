#!/usr/bin/env bash
# 一键初始化：生成 .env -> 修正目录权限 -> 启动容器
set -euo pipefail
cd "$(dirname "$0")"

if ! command -v docker >/dev/null 2>&1; then
  echo "[x] 未检测到 docker，请先安装 Docker Desktop / Docker Engine" >&2
  exit 1
fi

if ! docker compose version >/dev/null 2>&1 && ! command -v docker-compose >/dev/null 2>&1; then
  echo "[x] 未检测到 docker compose 插件" >&2
  exit 1
fi

COMPOSE="docker compose"
if ! docker compose version >/dev/null 2>&1; then COMPOSE="docker-compose"; fi

if [ ! -f .env ]; then
  cp .env.example .env
  echo "[+] 已生成 .env（生产环境请修改其中的数据库密码）"
fi

# 运行期需要可写的目录
WRITABLE="web/runtime web/upload web/application/data web/application/extra web/appapi/data web/static/imgcache"
for d in $WRITABLE; do
  mkdir -p "$d" 2>/dev/null || true
done

if [ "$(uname -s)" = "Linux" ]; then
  echo "[*] 修正目录属主为 1000:1000（与容器内 www-data 对齐）"
  sudo chown -R 1000:1000 web/runtime web/upload web/application/data web/application/extra web/appapi/data web/static/imgcache 2>/dev/null || \
    echo "[!] chown 失败，若出现 500 错误请手动执行：sudo chown -R 1000:1000 web/"
  for d in $WRITABLE; do chmod -R a+rwX "$d" 2>/dev/null || true; done
fi

echo "[*] 构建并启动容器（首次会拉取镜像 + 建库，约 2-5 分钟）"
$COMPOSE up -d --build

echo "[*] 等待数据库就绪…"
for i in $(seq 1 60); do
  if docker inspect --format '{{.State.Health.Status}}' dd-tv-db 2>/dev/null | grep -q healthy; then
    echo "[+] 数据库就绪"
    break
  fi
  sleep 2
done

PORT=$(grep -E '^HTTP_PORT=' .env | cut -d= -f2)
echo
echo "=============================================="
echo " 前台：  http://localhost:${PORT:-8080}/"
echo " 后台：  http://localhost:${PORT:-8080}/admin_a.php"
echo " 账号：  admin"
echo " 密码：  admin888      <-- 登录后立刻改"
echo "=============================================="
echo " 若前台报 500：bash scripts/fix-perm.sh"
