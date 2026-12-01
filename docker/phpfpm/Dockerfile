FROM php:7.4-fpm

# 与宿主常用 UID/GID 对齐，避免挂载目录权限错乱（Linux 下首个用户通常是 1000）
RUN set -eux; \
    if getent group 1000 >/dev/null; then \
        : ; \
    else \
        groupmod -g 1000 www-data 2>/dev/null || true; \
    fi; \
    usermod -u 1000 www-data 2>/dev/null || true

RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends \
        libfreetype6-dev libjpeg62-turbo-dev libpng-dev; \
    docker-php-ext-configure gd --with-freetype --with-jpeg; \
    docker-php-ext-install -j"$(nproc)" pdo_mysql gd; \
    apt-get clean; rm -rf /var/lib/apt/lists/*

# 站点根目录（compose 挂载覆盖）
WORKDIR /var/www/html
