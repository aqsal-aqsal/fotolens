# syntax=docker/dockerfile:1

# Stage 1: Install PHP Production Dependencies
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-scripts \
    --no-progress \
    --prefer-dist \
    --optimize-autoloader \
    --ignore-platform-reqs

# Stage 2: Build Frontend Assets (Vite + Tailwind CSS v4 + Self-Hosted Fonts)
FROM node:22-alpine AS frontend
WORKDIR /app
COPY package.json package-lock.json vite.config.js ./
RUN npm ci --no-audit --no-fund
COPY resources ./resources
COPY public ./public
COPY --from=vendor /app/vendor ./vendor
RUN mkdir -p storage/framework/views && npm run build

# Stage 3: PHP 8.4 + Apache Hardened Production Runtime
FROM php:8.4-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
    libpng-dev \
    libjpeg62-turbo-dev \
    libwebp-dev \
    libfreetype6-dev \
    libzip-dev \
    libsqlite3-dev \
    libonig-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        exif \
        gd \
        mbstring \
        opcache \
        pdo_mysql \
        pdo_sqlite \
        zip \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Hardened PHP runtime configuration for FotoLens
RUN { \
    echo "upload_max_filesize = 12M"; \
    echo "post_max_size = 16M"; \
    echo "max_file_uploads = 3"; \
    echo "memory_limit = 256M"; \
    echo "max_execution_time = 90"; \
    echo "expose_php = Off"; \
    echo "display_errors = Off"; \
    echo "display_startup_errors = Off"; \
    echo "log_errors = On"; \
    echo "allow_url_fopen = Off"; \
    echo "allow_url_include = Off"; \
    echo "cgi.fix_pathinfo = 0"; \
    echo "session.use_strict_mode = 1"; \
    echo "session.cookie_httponly = 1"; \
} > /usr/local/etc/php/conf.d/fotolens.ini

# Point Apache DocumentRoot to Laravel /public and apply server-level security hardening
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && { \
        echo "ServerTokens Prod"; \
        echo "ServerSignature Off"; \
        echo "TraceEnable Off"; \
        echo "<FilesMatch \"^\\.\">"; \
        echo "    Require all denied"; \
        echo "</FilesMatch>"; \
        echo "<Directory \"/var/www/html/public/storage\">"; \
        echo "    Options -Indexes -ExecCGI -Includes"; \
        echo "    AllowOverride None"; \
        echo "    Header set X-Content-Type-Options \"nosniff\""; \
        echo "    <FilesMatch \"\\.(?i:php[0-9]?|phtml|phar|cgi|pl|py|sh|s?html?|svg|js|xml)$\">"; \
        echo "        Require all denied"; \
        echo "    </FilesMatch>"; \
        echo "</Directory>"; \
        echo "<Directory \"/var/www/html/storage/app/public\">"; \
        echo "    Options -Indexes -ExecCGI -Includes"; \
        echo "    AllowOverride None"; \
        echo "    Header set X-Content-Type-Options \"nosniff\""; \
        echo "    <FilesMatch \"\\.(?i:php[0-9]?|phtml|phar|cgi|pl|py|sh|s?html?|svg|js|xml)$\">"; \
        echo "        Require all denied"; \
        echo "    </FilesMatch>"; \
        echo "</Directory>"; \
    } > /etc/apache2/conf-available/fotolens-hardening.conf \
    && a2enconf fotolens-hardening

WORKDIR /var/www/html

COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=frontend /app/public/build ./public/build

RUN mkdir -p storage/app/public/scans storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache database \
    && rm -f bootstrap/cache/*.php \
    && chown -R www-data:www-data storage bootstrap/cache database public

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh && chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 8080

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
