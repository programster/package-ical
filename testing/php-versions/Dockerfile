# An image for testing the package on a specific version of PHP. Used by testing/run-all-php-versions.sh.
# Build with e.g.: docker build --build-arg PHP_VERSION=8.2 -t ical-php8.2-test testing/php-versions
ARG PHP_VERSION=8.2
FROM php:${PHP_VERSION}-cli
# The package needs mbstring, which not every official image has built in (8.6's didn't, when it came out).
RUN php -m | grep --quiet --ignore-case '^mbstring$' \
    || (apt-get update && apt-get install --yes libonig-dev && docker-php-ext-install mbstring)
