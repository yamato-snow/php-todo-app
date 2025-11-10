FROM php:8.2-apache

# Composerをインストール
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# PDO MySQL・mysqli拡張機能をインストール
RUN docker-php-ext-install pdo pdo_mysql mysqli

# Apacheのmod_rewriteを有効化
RUN a2enmod rewrite

# 作業ディレクトリを設定
WORKDIR /var/www/html

