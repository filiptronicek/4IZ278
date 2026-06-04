FROM mcr.microsoft.com/devcontainers/base:ubuntu-24.04

# Ubuntu 24.04 provides glibc 2.39, which is required by newer PHP tooling binaries.
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

RUN apt-get update \
    && export DEBIAN_FRONTEND=noninteractive \
    && apt-get install -y --no-install-recommends \
        mariadb-client \
        mariadb-server \
        phpmyadmin \
        php8.3-cli \
        php8.3-bcmath \
        php8.3-curl \
        php8.3-gd \
        php8.3-intl \
        php8.3-mbstring \
        php8.3-mysql \
        php8.3-sqlite3 \
        php8.3-xml \
        php8.3-zip \
        sqlite3 \
        unzip \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*
