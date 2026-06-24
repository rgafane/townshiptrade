FROM php:8.2-alpine

RUN docker-php-ext-install pdo pdo_mysql

RUN mkdir -p /var/www/html/uploads && chmod 755 /var/www/html/uploads

WORKDIR /var/www/html

COPY . .

EXPOSE 8080

CMD ["php", "-S", "0.0.0.0:8080", "-t", "/var/www/html"]
