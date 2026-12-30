FROM php:8.2-apache

# Enable Apache mod_rewrite
RUN a2enmod rewrite

# Suppress legacy notices/warnings in production while logging errors
RUN { \
    echo 'output_buffering = 4096'; \
    echo 'display_errors = Off'; \
    echo 'log_errors = On'; \
    echo 'error_reporting = E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING'; \
    echo 'session.cookie_httponly = 1'; \
  } > /usr/local/etc/php/conf.d/production.ini

WORKDIR /var/www/html

# Copy application files into Apache document root
COPY Park_Ticketing_System/ /var/www/html/

# Ensure uploads directory exists and permissions are set
RUN mkdir -p /var/www/html/assets/uploads \
    && chown -R www-data:www-data /var/www/html

# Copy entrypoint script to bind Apache to Render's $PORT
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

EXPOSE 8080

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
