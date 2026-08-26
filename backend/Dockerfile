# 使用官方 PHP 镜像
FROM php:8.2-fpm

# 安装系统依赖
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libicu-dev \
    zip \
    unzip \
    nginx \
    supervisor \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# 安装 PHP 扩展
RUN docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd intl

# 安装 Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# 设置工作目录
WORKDIR /var/www/html

# 允许Composer以root运行
ENV COMPOSER_ALLOW_SUPERUSER=1

# 复制项目文件
COPY . .

# 安装Laravel依赖（禁用脚本避免错误）
RUN composer install --no-dev --no-scripts --no-interaction

# 完成autoload
RUN composer dump-autoload --optimize

# 创建.env文件
RUN cp .env.example .env 2>/dev/null || true

# 设置权限
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html/storage \
    && chmod -R 755 /var/www/html/bootstrap/cache

# 复制 Nginx 配置
COPY ./docker/nginx.conf /etc/nginx/sites-available/default

# 复制 Supervisor 配置
COPY ./docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf

# 赋予启动脚本执行权限
RUN chmod +x /var/www/html/docker/entrypoint.sh

# 暴露端口
EXPOSE 80

# 使用启动脚本
ENTRYPOINT ["/var/www/html/docker/entrypoint.sh"]

# 启动 Supervisor
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]
