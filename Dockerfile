# ==============================================================================
# AM University Management System - Production Dockerfile (PHP 8.2 + Apache)
# ==============================================================================

FROM php:8.2-apache

# Install required system packages and PHP PDO extensions (MySQL & SQLite)
RUN apt-get update && apt-get install -y \
    libsqlite3-dev \
    default-mysql-client \
    libzip-dev \
    zip \
    && docker-php-ext-install pdo pdo_mysql pdo_sqlite \
    && rm -rf /var/lib/apt/lists/*

# Enable Apache rewrite and headers modules for CORS
RUN a2enmod rewrite headers

# Copy Apache VirtualHost configuration
COPY backend/aws-setup/apache-vhost.conf /etc/apache2/sites-available/000-default.conf

# Set working directory
WORKDIR /var/www/am-university/backend

# Copy application backend files
COPY backend/ /var/www/am-university/backend/

# Set proper ownership and permissions for Apache
RUN chown -R www-data:www-data /var/www/am-university \
    && chmod -R 755 /var/www/am-university

# Expose HTTP port 80
EXPOSE 80

# Run Apache in foreground
CMD ["apache2-foreground"]
