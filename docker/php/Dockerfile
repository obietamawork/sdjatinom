FROM php:8.3-apache

# Enable Apache modules
RUN a2enmod rewrite

# Install system dependencies
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libicu-dev \
        libonig-dev \
        libjpeg62-turbo-dev \
        libpng-dev \
        libwebp-dev \
        libzip-dev \
        unzip \
        git \
    && rm -rf /var/lib/apt/lists/*

# Configure and install PHP extensions
RUN docker-php-ext-configure gd \
        --with-jpeg \
        --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        exif \
        gd \
        intl \
        mbstring \
        pdo_mysql \
        zip

# Set Apache document root
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public_html

# Configure Apache virtual hosts
RUN sed -ri \
        -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' \
        /etc/apache2/sites-available/*.conf \
    && sed -ri \
        -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' \
        /etc/apache2/apache2.conf \
        /etc/apache2/conf-available/*.conf

# Allow Laravel .htaccess rules
RUN sed -ri \
    -e 's!AllowOverride None!AllowOverride All!g' \
    /etc/apache2/apache2.conf

# Install Composer
COPY --from=composer:2.8 /usr/bin/composer /usr/local/bin/composer

# Copy OPcache development configuration
COPY docker/php/conf.d/opcache-development.ini /usr/local/etc/php/conf.d/opcache-development.ini
COPY docker/php/conf.d/security.ini /usr/local/etc/php/conf.d/security.ini
COPY docker/php/conf.d/uploads.ini /usr/local/etc/php/conf.d/uploads.ini

# Copy custom entrypoint
COPY docker/app-entrypoint.sh /usr/local/bin/app-entrypoint
RUN chmod +x /usr/local/bin/app-entrypoint

WORKDIR /var/www/html

ENTRYPOINT ["app-entrypoint"]
CMD ["apache2-foreground"]

EXPOSE 80
