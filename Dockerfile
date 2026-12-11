FROM php:8.3-apache

# GD (jpeg/png/webp decode/scale/encode only - no freetype), exif, pdo_mysql.
# pdo_sqlite, fileinfo and mbstring are already compiled into the base image.
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends libjpeg62-turbo-dev libpng-dev libwebp-dev; \
    docker-php-ext-configure gd --with-jpeg --with-webp; \
    docker-php-ext-install -j"$(nproc)" gd exif pdo_mysql; \
    rm -rf /var/lib/apt/lists/*

COPY docker/php.ini "$PHP_INI_DIR/conf.d/zz-app.ini"
COPY docker/apache-vhost.conf /etc/apache2/sites-available/app.conf
RUN set -eux; \
    a2enmod rewrite headers remoteip; \
    a2dissite 000-default; \
    a2ensite app; \
    : > /etc/apache2/ports.conf; \
    printf 'ServerTokens Prod\nServerSignature Off\nServerName localhost\n' > /etc/apache2/conf-available/zz-hardening.conf; \
    a2enconf zz-hardening

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
COPY docker/make-config.php /usr/local/bin/make-config.php
COPY docker/auto-install.php /usr/local/bin/auto-install.php
# Pristine copy: uploads/work becomes a symlink to the data dir at runtime.
COPY uploads/work/.htaccess /usr/local/share/tss/uploads.htaccess
RUN chmod 755 /usr/local/bin/entrypoint.sh

COPY . /var/www/html/
# docker/ must be in the build context for the COPYs above; drop it from the web root.
RUN rm -rf /var/www/html/docker \
    && chown -R root:root /var/www/html

ENV PORT=10000 DATA_DIR=/var/data
EXPOSE 10000
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
