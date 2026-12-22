FROM php:8.3-apache
RUN a2enmod rewrite
COPY . /var/www/html/
# The host gives the port in PORT. Without it, Apache uses port 80.
CMD ["sh", "-c", "sed -i -E \"s/^Listen .*/Listen ${PORT:-80}/\" /etc/apache2/ports.conf && sed -i -E \"s/<VirtualHost \\*:[0-9]+>/<VirtualHost *:${PORT:-80}>/\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]
