FROM php:8.5-cli

LABEL org.opencontainers.image.source="https://github.com/ZemEr1001/symfony-value-object-demo"

ARG USER_ID=1000
ARG GROUP_ID=1000

RUN addgroup --gid $GROUP_ID developer && \
    adduser --disabled-password --gecos '' --uid $USER_ID --gid $GROUP_ID developer


RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libicu-dev libonig-dev libsqlite3-dev \
    && docker-php-ext-install mbstring intl pdo_sqlite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN curl -sS https://get.symfony.com/cli/installer | bash
RUN cp /root/.config/symfony-cli/bin/symfony /usr/local/bin

USER developer:developer

WORKDIR /app
