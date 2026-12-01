# 看了么 · 影视站（maccms10 二次开发）

一套可直接部署的 PHP 影视站点：**maccms10 内核 + 定制模板 + 自研播放器链路 + 多源增量采集调度**。

下载后三条命令即可在本机跑起来，不需要改任何代码。

> ⚠️ 本项目仅供**技术学习与自建站研究**。影视内容版权归原权利人，使用者需自行承担合规责任。

---

## 目录

- [功能特性](#功能特性)
- [快速开始（Docker，推荐）](#快速开始docker推荐)
- [目录结构](#目录结构)
- [后台使用](#后台使用)
- [采集系统](#采集系统)
- [手动部署（LNMP，不用 Docker）](#手动部署lnmp不用-docker)
- [配置项说明](#配置项说明)
- [常见问题](#常见问题)
- [许可与致谢](#许可与致谢)

---

## 功能特性

| 模块 | 说明 |
|---|---|
| **前台** | 首页分区/排行榜/分类筛选/搜索联想/播放页，PC + 移动端自适应（`duoduo` 模板） |
| **播放链路** | 双模式：`ps=0` 直连 HLS；`ps=1` 走本站代理 `/xnuw.php` → `/stream.php`（解决跨域/防盗链/混合内容） |
| **自研播放器** | `ddplayer.js`：多线路切换、自动换源（上限 3 次）、记忆播放、下一集导航、弹幕层 |
| **弹幕** | `danmaku.php` + `mac_danmaku` 表，支持提交/审核/按时间轴渲染 |
| **采集调度** | 8 个资源源增量采集，支持按小时窗口、断点续采、内存守卫、同名老片并线、自动清搜索缓存 |
| **后台** | maccms 原生管理后台（已改名为 `admin_a.php` 降低扫描命中）+ 「采集运行」可视化页 |
| **App 接口** | `appapi/`：独立于 maccms 的 REST 层（首页/列表/详情/搜索/登录/收藏/弹幕），失败可整个目录删除回滚 |
| **H5** | `h5/`：uni-app 构建产物，可直接作为移动端网页版 |
| **搜索优化** | `suggest.php` 搜索联想（限流 + 拼音）、`mac_vod_sidx` 索引表、搜索结果缓存 |

---

## 快速开始（Docker，推荐）

### 前置要求

- Docker Desktop（Windows / macOS）或 Docker Engine + Compose 插件（Linux）
- 空闲端口 `8080`（可在 `.env` 改）
- 约 2GB 可用内存

### 三步启动

```bash
# 1. 启动（首次会拉镜像 + 建库，约 2-5 分钟）
bash setup.sh

# 2. 打开前台
#    http://localhost:8080/

# 3. 打开后台
#    http://localhost:8080/admin_a.php
#    账号 admin   密码 admin888      ← 登录后立刻改
```

`setup.sh` 做了四件事：生成 `.env` → 建运行目录 → 修正目录属主 → 起容器并等数据库就绪。

### 手动用 compose 命令

```bash
cp .env.example .env     # 改里面的数据库密码
docker compose up -d --build
docker compose logs -f php     # 看 PHP 日志
docker compose down            # 停止
docker compose down -v         # 停止并删除数据库数据（慎用）
```

### 首次进入后台该做什么

1. **改管理员密码** → 系统 → 管理员
2. **改站点地址** → 系统 → 网站信息 → 站点域名（改成你的域名，形如 `tv.example.com`）
3. **配采集资源站** → 采集 → 资源站，确认 API 可用
4. 改完清缓存：`docker restart dd-tv-php`

---

## 目录结构

```
.
├── docker-compose.yml          # 三容器编排：db / php / web
├── .env.example                # 环境变量模板（复制成 .env）
├── setup.sh                    # 一键初始化
├── scripts/fix-perm.sh         # 权限修复（前台 500 时用）
│
├── docker/
│   ├── nginx.conf              # nginx 站点配置（含 /suggest.php /xnuw.php /stream.php 限流）
│   ├── phpfpm/
│   │   ├── Dockerfile          # PHP 7.4-fpm + pdo_mysql + gd
│   │   ├── zz-opcache.ini      # opcache 调优
│   │   └── zzz-fpm-pool.conf   # php-fpm 进程池
│   └── initdb/
│       ├── 01-schema.sql       # 113 张表结构（首次启动自动导入）
│       └── 02-seed.sql         # 种子数据：管理员/分类/线路/3 个采集源
│
├── web/                        # 站点根目录（相当于 maccms10/）
│   ├── index.php               # 前台入口
│   ├── admin_a.php             # 后台入口（原名 admin.php，改名防扫描）
│   ├── api.php                 # maccms API 入口
│   ├── application/            # 框架应用层（含自建 CollectRun / Announce 等控制器）
│   ├── template/duoduo/        # 前台模板（html / css / js / fonts）
│   ├── template/_shared/       # 模板公共组件库
│   ├── thinkphp/               # ThinkPHP 5 内核
│   ├── vendor/                 # Composer 依赖
│   ├── static/                 # 静态资源（播放器 js、layui、ueditor）
│   ├── static_new/             # 新版静态资源（后台富文本/文档页使用）
│   ├── appapi/                 # App 接口层（独立配置与缓存）
│   ├── h5/                     # H5 前端（uni-app 构建产物）
│   ├── danmaku.php             # 弹幕接口
│   ├── stream.php              # HLS 流转发（白名单 m3u8 代理）
│   ├── xnuw.php                # 解析代理（官方页 → 可播地址）
│   ├── notice.php              # 站内通知接口
│   ├── suggest.php             # 搜索联想
│   ├── img.php                 # 图片防盗链代理
│   ├── collect_status.php      # 采集状态只读页（带 token）
│   └── runtime/                # 运行缓存（自动生成，不进版本库）
│
└── collect/                    # 采集调度（宿主机运行，不在容器内）
    ├── _env.sh                 # 公共环境（加载 config.env）
    ├── dd_config.py            # Python 侧公共配置
    ├── config.env.example      # 复制成 config.env
    ├── run_today_all.sh        # 每小时增量采集（主力）
    ├── run_night_all.sh        # 每天 02:00 全量并线
    ├── run_collect_flag.sh     # 消费后台触发标记
    ├── clear_search_cache.sh   # 清搜索 + appapi 缓存
    ├── gen_rank_sections.sh    # 首页板块静态直出
    ├── mem_watch.sh            # 内存看门狗
    ├── collect_today.py        # 多源合一增量采集器
    ├── collect_bfzy.py         # 暴风资源
    ├── collect_xgzy.py         # 西瓜资源
    ├── collect_newlines.py     # 电影天堂
    ├── collect_360zy.py        # 360 资源
    ├── collect_tw.py           # 自营线路（天微）
    ├── backfill_lines.py       # 全量并线补全（跨夜断点续跑）
    ├── sync_vod_sidx.py        # 同步搜索索引表
    ├── sync_vod_hits.py        # 同步播放量
    ├── sync_hero_tx.py         # 首页轮播海报
    ├── collect_run_record.py   # 采集运行记录（后台展示用）
    └── crontab.example         # crontab 示例
```

---

## 后台使用

### 入口

| 入口 | 地址 | 说明 |
|---|---|---|
| 前台 | `http://localhost:8080/` | 网站首页 |
| 后台 | `http://localhost:8080/admin_a.php` | 账号 `admin` / `admin888` |

### 常用菜单

| 菜单 | 路径 | 用途 |
|---|---|---|
| 视频管理 | 系统 → 视频管理 | 增删改影片、批量换线路、上下架 |
| 分类管理 | 系统 → 分类管理 | 电影/连续剧/综艺/动漫 + 子分类 |
| 采集资源站 | 采集 → 资源站 | 配置资源站 API（已预置 3 个） |
| 采集 | 采集 → 采集视频 | 手动按资源站拉取 |
| 调度任务 | 系统 → 调度任务 | 定时触发采集（对接宿主机脚本） |
| 采集运行 | 采集 → 采集运行 | 查看每轮采集新增/耗时（自建页） |
| 网站信息 | 系统 → 网站信息 | 站名、域名、SEO、模板选择 |
| 播放器 | 系统 → 播放器 | 线路排序、解析方式 |

### 改完配置必须做

```bash
docker restart dd-tv-php          # 清 opcache
# 模板改动还要清模板缓存
docker compose exec php rm -rf runtime/cache/* runtime/temp/*.php
```

---

## 采集系统

采集**不在容器里跑**（PHP 容器无 python3，也看不到宿主机文件）。链路：

```
crontab（每分钟）→ run_collect_flag.sh
   ├─ 若存在后台触发标记 _dd_run_collect.flag → 立即执行
crontab（每小时 :20）→ run_today_all.sh
   ├─ collect_today.py   --hours 26 --only 360zy
   ├─ collect_newlines.py --source dytt
   ├─ collect_bfzy.py    --hours 26
   ├─ collect_xgzy.py    --hours 26
   └─ collect_tw.py      --since 3
        ↓ 有新增则
   clear_search_cache.sh（清 mac_vod_search + appapi/*.cache）

crontab（每天 02:00）→ run_night_all.sh
   ├─ 四源增量（26h 窗口）
   ├─ backfill_lines.py（全量并线，跨夜断点续跑）
   ├─ sync_vod_sidx.py（同步搜索索引）
   └─ 清缓存
```

### 启用步骤

```bash
# 1. 配好数据库参数
cd collect
cp config.env.example config.env
vim config.env          # DD_DB_PASS 要和根目录 .env 的 DB_PASSWORD 一致

# 2. 确认 python3 可用、当前用户在 docker 组
python3 --version
docker ps                # 不报 permission denied 即可

# 3. 先手动跑一次验证
bash run_today_all.sh && tail -30 run_today_all_cron.log

# 4. 装 crontab
crontab -e               # 把 crontab.example 的行粘进去，改路径
```

### 单独跑某个源

```bash
cd collect
python3 collect_bfzy.py --hours 24 --dry-run     # 只抓不入库，验证链路
python3 collect_bfzy.py --hours 24 --max-pages 5 # 小范围试跑
python3 collect_newlines.py --source dytt --hours 24
python3 collect_tw.py --since 3
python3 collect_today.py --stats                 # 看各源命中量
```

### 后台手动触发一次采集

后台 → 系统 → 调度任务 → 点「测试」，会请求 `api.php/timming/index?name=collect_today_all&k=<token>`，
PHP 只写标记文件，由 `run_collect_flag.sh` 在下一分钟消费。

> token 在两处必须一致：
> - `web/application/extra/timming.php` 的 `param` 字段
> - `web/application/api/controller/Timming.php` 的 `$expect`（或环境变量 `DD_CRON_TOKEN`）
>
> 出厂值都是 `ddcron_change_me`，**上线前请改掉**。

### 采集后的红线

采集脚本直写 SQL，绕过 maccms 官方的缓存刷新流程，所以**有新片入库就必须清搜索缓存**，否则新片搜不到。
`run_today_all.sh` / `run_night_all.sh` 已按 `mac_vod` 行数差自动判断，手动跑脚本后请自己执行：

```bash
bash collect/clear_search_cache.sh
```

---

## 手动部署（LNMP，不用 Docker）

适合已有 PHP 环境的服务器。以 Ubuntu 22.04 + PHP 7.4 + MariaDB + nginx 为例。

### 1. 装依赖

```bash
sudo apt update
sudo apt install -y nginx mariadb-server php7.4-fpm php7.4-mysql php7.4-gd \
                    php7.4-mbstring php7.4-curl php7.4-xml python3
```

### 2. 建库导数据

```bash
sudo mysql -e "CREATE DATABASE maccms DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
sudo mysql -e "CREATE USER 'maccms'@'localhost' IDENTIFIED BY '你的密码';"
sudo mysql -e "GRANT ALL ON maccms.* TO 'maccms'@'localhost'; FLUSH PRIVILEGES;"

mysql -umaccms -p maccms < docker/initdb/01-schema.sql
mysql -umaccms -p maccms < docker/initdb/02-seed.sql
```

### 3. 放代码 + 配数据库

```bash
sudo cp -r web /var/www/html/maccms10
```

`web/application/database.php` 默认读环境变量，直接部署时改成写死：

```php
'hostname' => '127.0.0.1',
'database' => 'maccms',
'username' => 'maccms',
'password' => '你的密码',
```

同样要改的还有（都用 `getenv('DB_*')`，可改成写死或配 php-fpm 环境变量）：
`home_xds.php`、`danmaku.php`、`appapi/config.php`、`suggest.php`、`collect_line.php`

> 推荐做法：在 `/etc/php/7.4/fpm/pool.d/www.conf` 里加
> `env[DB_HOST]=127.0.0.1`、`env[DB_PASSWORD]=你的密码` 等，然后 `systemctl restart php7.4-fpm`。

### 4. 配 nginx

把 `docker/nginx.conf` 的内容放进 `/etc/nginx/sites-available/maccms`，改三处：

| 原值 | 改成 |
|---|---|
| `root /var/www/html;` | `root /var/www/html/maccms10;` |
| `fastcgi_pass php:9000;` | `fastcgi_pass unix:/run/php/php7.4-fpm.sock;` |

```bash
sudo ln -s /etc/nginx/sites-available/maccms /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
```

### 5. 权限

```bash
cd /var/www/html/maccms10
sudo chown -R www-data:www-data runtime upload application/data application/extra appapi/data appapi/cache
sudo chmod -R 775 runtime upload application/data application/extra appapi/data appapi/cache
```

### 6. 采集（可选）

```bash
cd collect
cp config.env.example config.env
vim config.env        # 改 DD_DB_* 为本地库参数
crontab -e            # 粘 crontab.example
```

---

## 配置项说明

### 根目录 `.env`

| 变量 | 默认 | 说明 |
|---|---|---|
| `HTTP_PORT` | `8080` | 对外端口 |
| `DB_NAME` | `maccms` | 数据库名 |
| `DB_USER` | `maccms` | 数据库用户 |
| `DB_PASSWORD` | `dd_db_change_me` | 数据库密码（**上线必改**） |
| `DB_ROOT_PASSWORD` | `dd_root_change_me` | root 密码（**上线必改**） |

### `collect/config.env`

| 变量 | 默认 | 说明 |
|---|---|---|
| `DD_BASE_DIR` | 空（=脚本目录） | 脚本工作目录，日志和状态文件落这里 |
| `DD_DB_CONTAINER` | `dd-tv-db` | 数据库容器名 |
| `DD_DB_USER` / `DD_DB_PASS` / `DD_DB_NAME` | `maccms` / `dd_db_change_me` / `maccms` | 与 `.env` 保持一致 |
| `DD_WEB_DIR` | `<collect>/../web` | 站点根目录（gen_rank_sections 用） |
| `DD_PHP_CONTAINER` | `dd-tv-php` | PHP 容器名 |
| `DD_PYTHON` | `python3` | Python 解释器路径 |

### 站点配置

站点信息存在 `web/application/extra/maccms.php`（PHP 数组，不是数据库）。
改完必须 `docker restart dd-tv-php`，否则 opcache 不刷新。

关键字段：

| 字段 | 说明 |
|---|---|
| `site.site_url` | 站点域名（不带协议），出厂 `localhost:8080` |
| `site.template_dir` | 前台模板目录，默认 `duoduo` |
| `app.player_sort` | 线路展示顺序（`1` = 按播放器 sort 降序） |

---

## 常见问题

### 前台 500 / 白屏

九成是目录权限。执行：

```bash
bash scripts/fix-perm.sh
```

仍不行看日志：

```bash
docker compose logs php --tail 50
docker compose exec php tail -50 runtime/log/$(date +%Y%m)/$(date +%d).log
```

### 搜索很慢（7 秒左右）

`mac_vod_search` 缓存被清空后的首次搜索要全表扫描。属正常，第二次命中缓存约 0.5 秒。
如果长期慢，检查该表是否有数据：`docker compose exec db mysql -umaccms -p maccms -e "SELECT COUNT(*) FROM mac_vod_search"`。

### 采集跑了但页面没变化

三个可能：
1. **没清模板/搜索缓存** → 跑 `bash collect/clear_search_cache.sh` + `docker restart dd-tv-php`
2. **采集脚本连错库** → 核对 `collect/config.env` 的 `DD_DB_PASS` 是否与 `.env` 一致
3. **`mac_vod_sidx` 没同步** → `python3 collect/sync_vod_sidx.py`

### 播放页黑屏 / 一直转圈

- `ps=0`（直连）模式：源站 m3u8 被跨域或防盗链拦截 → 改成 `ps=1` 走代理
- `ps=1`（代理）模式：检查 `/xnuw.php`、`/stream.php` 是否 500，看 nginx 日志
- 播放页 URL 必须带 `?dd_play=1` 才会初始化播放器

### 改了 `ddplayer.js` 没生效

浏览器缓存。要同步升版本号：`template/duoduo/js/ddplayer.js` 里的 `var VER`，
以及引用它的 `template/duoduo/html/vod/play.html` 的 `?v=` 参数。

### 采集脚本报 `permission denied while trying to connect to the docker API`

当前用户不在 docker 组：

```bash
sudo usermod -aG docker $USER    # 重新登录生效
```

### 内存小的机器（2GB）采集把机器跑满

`run_today_all.sh` / `run_night_all.sh` 已带 `nice 19 + ionice c3 + flock` 防并发，
子脚本自带内存守卫。另外 `mem_watch.sh` 每 5 分钟检查，可用内存 < 100MB 时会叫停批量任务。
如果还是不稳，把 `--max-pages` 调小，或错开 `run_night_all.sh` 的执行时间。

### 端口 8080 被占用

改 `.env` 的 `HTTP_PORT=9090`，然后 `docker compose up -d`。

---

## 许可与致谢

- 内核基于 **苹果CMS maccms10**（Apache-2.0），版权归原作者 magicblack 所有。
  本项目对其做了大量修改：模板定制、播放链路重写、采集调度、弹幕、App 接口、后台增强。
- 本项目自己的修改部分同样以 **Apache-2.0** 发布，保留原协议声明。
- 仓库中**不含**任何影视内容、数据库业务数据、APK 安装包、服务器凭据。
  `02-seed.sql` 仅含表结构与最基础种子（1 个管理员、分类、3 个公开采集源）。

再次提醒：**请勿将本项目用于侵权传播**。技术归技术，责任归使用者。
