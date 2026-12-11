FROM php:8.4-apache

RUN if ! php -r 'exit(extension_loaded("curl") ? 0 : 1);'; then \
      apt-get update \
      && apt-get install -y --no-install-recommends libcurl4-openssl-dev \
      && docker-php-ext-install -j2 curl \
      && apt-get purge -y libcurl4-openssl-dev \
      && rm -rf /var/lib/apt/lists/*; \
    fi \
    && php -r 'exit(extension_loaded("curl") && extension_loaded("json") ? 0 : 1);'
