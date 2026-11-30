# Alpine 3.24 提供持续更新的 PHP 8.3；低于 8.3.36 的版本由构建期断言拒绝。
FROM alpine:3.24

ENV TIMEZONE=Asia/Shanghai \
    PHP_MEMORY_LIMIT=512M \
    MAX_UPLOAD=50M \
    PHP_MAX_FILE_UPLOAD=20 \
    PHP_MAX_POST=100M

# 中科大源；PHP 安全下限不依赖镜像源中的具体补丁版本。
RUN sed -i 's/dl-cdn.alpinelinux.org/mirrors.ustc.edu.cn/g' /etc/apk/repositories

# 锁定 PHP 8.3 小版本线并允许安全补丁升级。
# JSON 和 zlib 已由 php83-common 提供；PHP 8.3 不再提供 mcrypt，项目也未调用 mcrypt_*。
RUN apk update \
    && apk upgrade \
    && apk add --no-cache \
    tzdata \
    nginx \
    curl \
    supervisor \
    "php83~8.3" \
    "php83-dev~8.3" \
    "php83-fpm~8.3" \
    "php83-bcmath~8.3" \
    "php83-xmlwriter~8.3" \
    "php83-ctype~8.3" \
    "php83-curl~8.3" \
    "php83-exif~8.3" \
    "php83-iconv~8.3" \
    "php83-intl~8.3" \
    php83-json \
    "php83-mbstring~8.3" \
    "php83-opcache~8.3" \
    "php83-openssl~8.3" \
    "php83-pdo~8.3" \
    "php83-mysqlnd~8.3" \
    "php83-mysqli~8.3" \
    "php83-pdo_mysql~8.3" \
    "php83-phar~8.3" \
    "php83-posix~8.3" \
    "php83-session~8.3" \
    "php83-xml~8.3" \
    "php83-simplexml~8.3" \
    "php83-zip~8.3" \
    "php83-dom~8.3" \
    "php83-tokenizer~8.3" \
    "php83-gd~8.3" \
    "php83-fileinfo~8.3" \
    "php83-xmlreader~8.3" \
    && ln -sf /usr/bin/php83 /usr/bin/php \
    && cp /usr/share/zoneinfo/${TIMEZONE} /etc/localtime \
    && echo "${TIMEZONE}" > /etc/timezone \
    && apk del tzdata \
    && rm -rf /var/cache/apk/* /tmp/* /var/tmp/*

# 构建期 fail-closed：防止静默产出包含 PHP2Shell 漏洞的镜像。
RUN php -r 'if (version_compare(PHP_VERSION, "8.3.36", "<")) { echo "ERROR: PHP ".PHP_VERSION." < 8.3.36\n"; exit(1); }' \
    && php -v | head -n 1

# 配置 PHP-FPM、PHP 和 Nginx；保留项目原有容量参数及 cgi.fix_pathinfo=0。
RUN mkdir -p /var/run/php-fpm /php_tmp_dir /var/log/nginx /var/lib/nginx /var/cache/nginx \
    && chown root:nginx /var/run/php-fpm \
    && chmod 775 /var/run/php-fpm \
    && chown -R nginx:nginx /php_tmp_dir /var/log/nginx /var/lib/nginx /var/cache/nginx \
    && chmod 755 /php_tmp_dir \
    && sed -i \
        -e "s/;catch_workers_output\s*=\s*yes/catch_workers_output = yes/g" \
        -e "s/pm.max_children = 5/pm.max_children = 4/g" \
        -e "s/pm.start_servers = 2/pm.start_servers = 3/g" \
        -e "s/pm.min_spare_servers = 1/pm.min_spare_servers = 2/g" \
        -e "s/pm.max_spare_servers = 3/pm.max_spare_servers = 4/g" \
        -e "s/^;*pm\.max_requests.*/pm.max_requests = 200/" \
        -e "s/user = nobody/user = nginx/g" \
        -e "s/group = nobody/group = nginx/g" \
        -e "s/;listen.mode = 0660/listen.mode = 0660/g" \
        -e "s/;listen.owner = nobody/listen.owner = nginx/g" \
        -e "s/;listen.group = nobody/listen.group = nginx/g" \
        -e "s/listen = 127.0.0.1:9000/listen = \/var\/run\/php-fpm.sock/g" \
        -e "s/^;clear_env = no$/clear_env = no/" \
        -e "s/;request_terminate_timeout = 0/request_terminate_timeout = 60/" \
        /etc/php83/php-fpm.d/www.conf \
    && sed -i \
        -e "s|;*date.timezone =.*|date.timezone = ${TIMEZONE}|i" \
        -e "s|;*memory_limit =.*|memory_limit = ${PHP_MEMORY_LIMIT}|i" \
        -e "s|;*upload_max_filesize =.*|upload_max_filesize = ${MAX_UPLOAD}|i" \
        -e "s|;*max_file_uploads =.*|max_file_uploads = ${PHP_MAX_FILE_UPLOAD}|i" \
        -e "s|;*post_max_size =.*|post_max_size = ${PHP_MAX_POST}|i" \
        -e "s|;*cgi.fix_pathinfo=.*|cgi.fix_pathinfo = 0|i" \
        -e "s/;upload_tmp_dir =/upload_tmp_dir = \/php_tmp_dir/g" \
        -e "s/;opcache.enable=1/opcache.enable=1/g" \
        -e "s/;opcache.memory_consumption=128/opcache.memory_consumption=128/g" \
        -e "s/;opcache.interned_strings_buffer=8/opcache.interned_strings_buffer=16/g" \
        -e "s/;opcache.max_accelerated_files=10000/opcache.max_accelerated_files=20000/g" \
        -e "s/;opcache.revalidate_freq=2/opcache.revalidate_freq=60/g" \
        -e "s/;opcache.jit_buffer_size=40M/opcache.jit_buffer_size=0/g" \
        /etc/php83/php.ini \
    && printf '\nsession.upload_progress.enabled = 0\n' >> /etc/php83/php.ini \
    && sed -i \
        -e "s/#user  nobody;/user nginx;/g" \
        -e "s/#error_log  logs\/error.log;/error_log \/var\/log\/nginx\/error.log warn;/g" \
        -e "s/#pid        logs\/nginx.pid;/pid \/var\/run\/nginx.pid;/g" \
        /etc/nginx/nginx.conf

COPY docker/supervisor /etc/supervisor.d
COPY docker/conf/php-server.conf /etc/nginx/http.d/default.conf

COPY . /www/wwwroot
WORKDIR /www/wwwroot

EXPOSE 8080

CMD ["sh", "/www/wwwroot/startup.sh"]
