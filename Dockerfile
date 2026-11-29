# Image de production du site Téléthon (PHP-FPM + Nginx dans un seul conteneur).
# Les assets Vite sont compilés AVANT, en local (public/assets), puis envoyés avec le code.
FROM serversideup/php:8.4-fpm-nginx

USER root
RUN install-php-extensions gd intl
USER www-data

COPY --chown=www-data:www-data . /var/www/html

RUN composer install --no-dev --optimize-autoloader --no-interaction --no-progress
