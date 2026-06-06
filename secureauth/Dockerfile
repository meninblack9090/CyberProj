FROM php:8.2-apache

# Install PDO MySQL extension for database connectivity
RUN docker-php-ext-install pdo pdo_mysql

# Enable Apache rewrite module (useful for SEO friendly routing)
RUN a2enmod rewrite

# Set the working directory
WORKDIR /var/www/html

# Copy the application files
COPY . /var/www/html/

# Adjust file permissions for web server
RUN chown -R www-data:www-data /var/www/html

# Expose port 80
EXPOSE 80
