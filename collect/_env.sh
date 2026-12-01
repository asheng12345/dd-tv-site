#!/bin/bash
# ============================================================
# _env.sh —— 采集脚本公共环境
#   加载同目录 config.env，导出路径 / 容器名 / 数据库参数。
#   其它脚本用法（必须放在第一行逻辑之前）：
#     BASE=$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)
#     . "$BASE/_env.sh"
# ============================================================
BASE=$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)

if [ -f "$BASE/config.env" ]; then
    set -a
    # shellcheck disable=SC1091
    . "$BASE/config.env"
    set +a
fi

# 站点根目录：默认取仓库内同级 web/，可用 DD_WEB_DIR 覆盖
WEB="${DD_WEB_DIR:-$BASE/../web}"

DB_C="${DD_DB_CONTAINER:-dd-tv-db}"
DB_U="${DD_DB_USER:-maccms}"
DB_P="${DD_DB_PASS:-dd_db_change_me}"
DB_N="${DD_DB_NAME:-maccms}"
PHP_C="${DD_PHP_CONTAINER:-dd-tv-php}"

PY="${DD_PYTHON:-python3}"
DOCKER="${DD_DOCKER:-docker}"
