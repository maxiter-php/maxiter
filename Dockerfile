# Official image of PHP 8.2
FROM php:8.2-apache

####################################

# Dependencies of PHP
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libpq-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    libgpgme-dev \
    curl \
    unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install gd pdo_mysql mbstring xml zip pdo_pgsql opcache \
    && pecl install gnupg \
    && docker-php-ext-enable gnupg \
    && a2enmod rewrite headers expires deflate \
    && rm -rf /var/lib/apt/lists/*


# Workspace 
WORKDIR /var/www/html
COPY . /var/www/html

# PHP configuration
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-maxiter.ini

# env.ini and .env are not copied to the image (.dockerignore), mount them when running:
# docker run -v ./env.ini:/var/www/html/env.ini:ro -p 7000:80 maxiter-php/maxiter

# Apache configuration
COPY docker/vhost.conf /etc/apache2/sites-available/000-default.conf

# Expose port 80
EXPOSE 80