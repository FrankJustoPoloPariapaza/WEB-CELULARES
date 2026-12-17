FROM drupal:11-php8.3-apache
WORKDIR /opt/drupal
RUN php -m | grep -qi '^bcmath$' || docker-php-ext-install bcmath
RUN COMPOSER_ALLOW_SUPERUSER=1 composer require "drupal/commerce:^3" "drush/drush:^13" --no-interaction --prefer-dist --no-progress && composer clear-cache
COPY module/ web/modules/custom/alezak_shop/
COPY theme/ web/themes/custom/alezak/
RUN a2enmod rewrite && chown -R www-data:www-data web/modules/custom web/themes/custom
