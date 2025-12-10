FROM php:8.2-apache

# Install driver PDO MySQL di dalam container
RUN docker-php-ext-install pdo pdo_mysql

# Copy semua file project ke dalam container
COPY . /var/www/html

# (opsional) aktifkan mod_rewrite kalau nanti butuh
RUN a2enmod rewrite
