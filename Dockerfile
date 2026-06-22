# Usar una imagen base de PHP con Apache
FROM php:8.0.30-apache

# Instalar las extensiones de PHP necesarias
RUN apt-get update && apt-get install -y \
    libzip-dev \
    libpq-dev \
    libxml2-dev \
    libbz2-dev \
    libpng-dev \
    libxpm-dev \
    libfreetype6-dev \
    libjpeg62-turbo-dev \
    libcurl4-openssl-dev \
    zlib1g-dev \
    libicu-dev \
    g++ \
    libmcrypt-dev \
    libonig-dev \
    libxslt1-dev \
    libldap2-dev \
    zip \
    libwebp-dev \
    && apt-get clean 

RUN rm -rf /var/lib/apt/lists/* /tmp/* /var/tmp/* /usr/share/doc/* /var/cache/apt/archives/*

RUN docker-php-ext-install zip bz2 mysqli mbstring curl sockets bcmath soap calendar pgsql exif gettext xsl pdo pdo_mysql

RUN docker-php-ext-configure intl \
    && docker-php-ext-install intl

RUN docker-php-ext-configure gd --with-webp --with-jpeg --with-freetype \
    && docker-php-ext-install -j$(nproc) gd

RUN docker-php-ext-install ldap && \
    docker-php-ext-configure ldap

# Copiar el archivo de configuración de PHP
# COPY php.ini /usr/local/etc/php/

# Configurar Apache
RUN a2enmod rewrite

# Exponer el puerto 80 para el servidor Apache
EXPOSE 80

# Configurar el directorio de trabajo
WORKDIR /var/www/html

# Copiar los archivos de la aplicación
# COPY . /var/www/html/

# Establecer el comando para iniciar Apache
CMD ["apache2-foreground"]