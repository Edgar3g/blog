FROM php:8.6-fpm-alpine

RUN apk add --no-cache \
        libpq \
        icu-libs \
        icu-data-full \
        oniguruma \
        libpng \
        libjpeg-turbo \
        libwebp \
        libwebpdemux \
        libwebpmux \
        libwebpdecoder \
        freetype \
    && apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        libpq-dev \
        icu-dev \
        oniguruma-dev \
        libpng-dev \
        libjpeg-turbo-dev \
        libwebp-dev \
        freetype-dev \
    && docker-php-ext-configure gd \
        --with-freetype \
        --with-jpeg \
        --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_pgsql \
        pgsql \
        mbstring \
        intl \
        gd \
    && apk del --no-network .build-deps

COPY php.ini /usr/local/etc/php/conf.d/99-app.ini
COPY entrypoint.sh /usr/local/bin/entrypoint.sh

RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh

WORKDIR /var/www/html

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php-fpm"]
