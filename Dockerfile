FROM php:8.2-apache

# Install PHP extensions
RUN apt-get update && apt-get install -y \
    libpng-dev libjpeg-dev libwebp-dev libzip-dev unzip curl \
    && docker-php-ext-install pdo pdo_mysql gd zip curl \
    && a2enmod rewrite

# Copy project files
COPY . /var/www/html/

# Set permissions for uploads
RUN chown -R www-data:www-data /var/www/html/assets \
    && chmod -R 755 /var/www/html/assets

# Apache config — allow .htaccess
RUN echo '<Directory /var/www/html>\n\
    AllowOverride All\n\
    Require all granted\n\
</Directory>' > /etc/apache2/conf-available/betty.conf \
    && a2enconf betty

EXPOSE 80
