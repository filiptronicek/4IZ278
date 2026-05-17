FROM mcr.microsoft.com/devcontainers/base:2.0.4-noble

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

RUN apt-get update \
    && export DEBIAN_FRONTEND=noninteractive \
    && apt-get -y install --no-install-recommends \
        mariadb-client \
        nodejs \
        npm \
        php8.3-bcmath \
        php8.3-cli \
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
