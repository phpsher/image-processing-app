FROM php:8.4-fpm-bookworm

RUN apt-get update && apt-get install -y --no-install-recommends \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    pkg-config \
    libonig-dev \
    libxml2-dev \
    libpq-dev \
    fontconfig fonts-dejavu-core \
    build-essential \
    procps \
    curl \
    git \
    zip \
    unzip \
    && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-configure gd \
        --with-freetype \
        --with-jpeg \
    && docker-php-ext-install gd

RUN docker-php-ext-install pdo pdo_pgsql mbstring exif pcntl bcmath

RUN pecl install redis && docker-php-ext-enable redis

RUN echo "upload_max_filesize=10M" >> /usr/local/etc/php/conf.d/uploads.ini \
 && echo "post_max_size=15M" >> /usr/local/etc/php/conf.d/uploads.ini \
 && echo "memory_limit=512M" >> /usr/local/etc/php/conf.d/uploads.ini

RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

WORKDIR /var/www

COPY . /var/www
RUN chown -R www-data:www-data /var/www

EXPOSE 9000

CMD ["php-fpm"]
