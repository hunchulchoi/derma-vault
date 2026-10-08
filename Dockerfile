# syntax=docker/dockerfile:1
# Portainer Git 스택 배포용 이미지. 로컬 개발은 compose.yaml의 공식 이미지를 사용한다.
# gitignore된 vendor/와 서드파티 플러그인을 이미지에 베이크하고,
# 시작 시 derma-init.sh가 영구 볼륨으로 동기화한다.

FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
COPY wp-content/plugins/derma-vault wp-content/plugins/derma-vault
RUN composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader

FROM wordpress:cli-php8.3 AS wpcli

FROM wordpress:7.1-php8.3-apache

COPY --from=wpcli /usr/local/bin/wp /usr/local/bin/wp

# 배포 대상 코드 (볼륨 재사용 시에도 시작마다 동기화)
COPY --from=vendor /app/vendor /opt/derma/vendor
COPY wp-content/plugins/derma-vault /opt/derma/wp-content/plugins/derma-vault
COPY wp-content/themes/derma-vault /opt/derma/wp-content/themes/derma-vault

# 로컬 checkout에는 있지만 gitignore라 checkout에 없는 서드파티 플러그인 — 버전 고정
ARG RELEVANSSI_VERSION=4.28.2
ARG TWO_FACTOR_VERSION=0.16.0
RUN set -eu; \
    for spec in "relevanssi:${RELEVANSSI_VERSION}" "two-factor:${TWO_FACTOR_VERSION}"; do \
      slug="${spec%%:*}"; ver="${spec##*:}"; \
      php -r 'exit(copy($argv[1], "/tmp/plugin.zip") ? 0 : 1);' \
        "https://downloads.wordpress.org/plugin/${slug}.${ver}.zip"; \
      php -r '$z=new ZipArchive; exit($z->open("/tmp/plugin.zip")===true && $z->extractTo("/opt/derma/wp-content/plugins/") ? 0 : 1); $z->close();'; \
      rm /tmp/plugin.zip; \
    done

COPY docker/apache/derma-hardening.conf /etc/apache2/conf-enabled/derma-hardening.conf
COPY docker/php/derma-uploads.ini /usr/local/etc/php/conf.d/derma-uploads.ini
COPY docker/derma-init.sh /usr/local/bin/derma-init
RUN chmod +x /usr/local/bin/derma-init

ENTRYPOINT ["derma-init"]
CMD ["apache2-foreground"]
