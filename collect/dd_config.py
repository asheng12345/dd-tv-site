# -*- coding: utf-8 -*-
"""采集脚本共用配置 —— 所有数据库/路径参数集中在这里，改一处全局生效。

读取顺序：环境变量 > 同目录 config.env > 内置默认值。
config.env 格式：KEY=VALUE，一行一条，# 开头为注释。
"""
import os

HERE = os.path.dirname(os.path.abspath(__file__))


def _load_env_file(path):
    if not os.path.isfile(path):
        return
    with open(path, encoding='utf-8') as f:
        for raw in f:
            line = raw.strip()
            if not line or line.startswith('#') or '=' not in line:
                continue
            k, v = line.split('=', 1)
            k, v = k.strip(), v.strip().strip('"').strip("'")
            os.environ.setdefault(k, v)


_load_env_file(os.path.join(HERE, 'config.env'))


def _env(key, default=''):
    return os.environ.get(key) or default


# 脚本工作目录（日志、状态文件都放这里）
BASE_DIR = _env('DD_BASE_DIR', HERE)

# 数据库容器名（docker exec 用）
DOCKER_DB = _env('DD_DB_CONTAINER', 'dd-tv-db')
DB_USER = _env('DD_DB_USER', 'maccms')
DB_PASS = _env('DD_DB_PASS', 'dd_db_change_me')
DB_NAME = _env('DD_DB_NAME', 'maccms')
