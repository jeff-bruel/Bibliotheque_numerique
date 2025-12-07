# Étape 1 : Image officielle PHP avec Apache
FROM php:8.2-apache

# Étape 2 : Installer les extensions PHP nécessaires (MySQL, PDO, etc.)
RUN docker-php-ext-install mysqli pdo pdo_mysql

# Étape 3 : Activer le module Apache rewrite (utile pour les routes)
RUN a2enmod rewrite

# Étape 4 : Copier tout ton projet dans le dossier web
COPY . /var/www/html/

# Étape 5 : Donner les bons droits
RUN chown -R www-data:www-data /var/www/html

# Étape 6 : Exposer le port HTTP
EXPOSE 80

