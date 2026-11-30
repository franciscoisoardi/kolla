# syntax=docker/dockerfile:1-labs

FROM gitlab.siu.edu.ar:5005/siu/docker-php-legacy/8.1-alpine-rootless:v1.0.4 AS base

USER root

RUN \
    apk update && apk --no-cache add \
        gettext \
        graphviz \
        && echo "extension=apcu.so"  > /etc/php81/conf.d/20_apcu.ini \
        && echo "extension=redis.so" > /etc/php81/conf.d/20_redis.ini

ENV TOBA_PROYECTO=kolla
ENV TOBA_PROYECTO_DIR=/usr/local/app
ENV TOBA_INSTALACION_DIR=${TOBA_PROYECTO_DIR}/instalacion
ENV TOBA_DIR=${TOBA_PROYECTO_DIR}/vendor/siu-toba/framework

ENV PATH=${TOBA_PROYECTO_DIR}/bin:${TOBA_DIR}/bin:${PATH}

WORKDIR ${TOBA_PROYECTO_DIR}

###
FROM base AS dev-tools

ENV CACHE_DIR=/tmp/cache

RUN \
    apk update && apk --no-cache add \
        git \
        yarn \
    && \
    curl -sS "https://getcomposer.org/download/latest-2.x/composer.phar" -o /usr/local/bin/composer && \
    chmod +x /usr/local/bin/* && \
    mkdir -p ${CACHE_DIR}

ENV COMPOSER_CACHE_DIR=${CACHE_DIR}
ENV YARN_CACHE_FOLDER=${CACHE_DIR}

###
FROM dev-tools AS dev

ARG UID=1000

ENV USER=dev

RUN \
    adduser -h /usr/local/app -u ${UID} -G www-data -S ${USER} && \
    chown -R ${USER}:root \
        /usr/local/app \
        /run/apache2 \
        /var/log/apache2 \
        /etc/php81/conf.d \
        /etc/apache2/conf.d \
        /var/www/localhost/htdocs \
        /siu-entrypoint.d \
        ${CACHE_DIR}

COPY --chown=${USER}:root bin /usr/local/bin
COPY --chown=${USER}:root config/php-dev.ini /etc/php81/conf.d/90-php.ini

RUN \
    chmod +x /usr/local/bin/* && \
    ln -s /usr/local/bin/config-dev.sh /siu-entrypoint.d/00-config-dev.sh && \
    # Fix para las verificaciones del instalador
    ln -s /usr/sbin/httpd /usr/bin/apache2ctl

ENV ENTORNO_PRODUCCION=0
ENV TOBA_INSTANCIA=desarrollo

USER ${USER}

###
FROM dev-tools AS vendor

COPY --from=src_dir composer.json ${TOBA_PROYECTO_DIR}
COPY --from=src_dir composer.lock ${TOBA_PROYECTO_DIR}

RUN --mount=type=cache,target=${CACHE_DIR} \
    composer install --prefer-dist --no-dev --no-interaction --no-scripts

###
FROM vendor AS build

COPY --from=src_dir --chown=${USER}:root src ${TOBA_PROYECTO_DIR}/src

RUN --mount=type=cache,target=${CACHE_DIR} \
    composer dump-autoload --optimize --apcu && \
    composer run-script post-install-cmd && \
    chmod +x bin/*

RUN \
    rm -r ${TOBA_DIR}/proyectos/curso_intro && \
    rm -r ${TOBA_DIR}/proyectos/toba_editor && \
    rm -r ${TOBA_DIR}/proyectos/toba_referencia && \
    rm -r ${TOBA_DIR}/proyectos/toba_testing && \
    rm -r ${TOBA_DIR}/php/modelo/ddl/mysql && \
    rm -r ${TOBA_DIR}/php/3ros/jpgraph && \
    rm -r ${TOBA_DIR}/php/3ros/poidsy && \
    rm -r ${TOBA_DIR}/php/3ros/PHP* && \
    rm -r ${TOBA_DIR}/www/firmador_pdf && \
    rm -r ${TOBA_DIR}/www/swagger && \
    find . -type d -name ".git" | xargs rm -rf

###
FROM vendor AS metadatos

RUN \
    apk update && apk --no-cache add \
        postgresql \
    && \
    mkdir -p /run/postgresql && \
    chown postgres:postgres /run/postgresql && \
    su -c "initdb -D /var/lib/postgresql/data" postgres

ENV ENTORNO_PRODUCCION=1
ENV TOBA_INSTANCIA=produccion
ENV PROYECTO_DB_HOST=localhost
ENV PROYECTO_DB_PORT=5432
ENV PROYECTO_DB_DBNAME=${TOBA_PROYECTO}
ENV PROYECTO_DB_USERNAME=postgres
ENV PROYECTO_DB_PASSWORD=postgres
ENV PROYECTO_DB_SCHEMA=${TOBA_PROYECTO}
ENV PROYECTO_DB_ENCODING=LATIN1
ENV PROYECTO_DB_MOTOR=postgres7
ENV TOBA_DB_HOST=${PROYECTO_DB_HOST}
ENV TOBA_DB_PORT=${PROYECTO_DB_PORT}
ENV TOBA_DB_DBNAME=${PROYECTO_DB_DBNAME}
ENV TOBA_DB_USERNAME=${PROYECTO_DB_USERNAME}
ENV TOBA_DB_PASSWORD=${PROYECTO_DB_PASSWORD}
ENV TOBA_DB_SCHEMA=toba_${TOBA_PROYECTO}
ENV TOBA_DB_ENCODING=${PROYECTO_DB_ENCODING}
ENV TOBA_URL_BASE=http://localhost
ENV TOBA_USUARIO=toba
ENV TOBA_PASSWORD=toba123*-a

COPY instalacion/bases.ini ${TOBA_INSTALACION_DIR}/bases.ini
COPY instalacion/instalacion.ini ${TOBA_INSTALACION_DIR}/instalacion.ini
COPY instalacion/i__${TOBA_INSTANCIA}/instancia.ini ${TOBA_INSTALACION_DIR}/i__produccion/instancia.ini

COPY --from=src_dir metadatos ${TOBA_PROYECTO_DIR}/metadatos

RUN \
    su -c "pg_ctl start -D /var/lib/postgresql/data" postgres && \
    createdb -U postgres ${PROYECTO_DB_DBNAME} --owner=${PROYECTO_DB_USERNAME} && \
    toba instancia cargar && \
    toba proyecto compilar

###
FROM base AS prod

COPY --from=src_dir --chown=${USER}:root db ${TOBA_PROYECTO_DIR}/db

COPY --from=src_dir --chown=${USER}:root sql ${TOBA_PROYECTO_DIR}/sql

COPY --from=src_dir --chown=${USER}:root schemas ${TOBA_PROYECTO_DIR}/schemas

COPY --from=build --chown=${USER}:root ${TOBA_PROYECTO_DIR} ${TOBA_PROYECTO_DIR}

COPY --from=metadatos --chown=${USER}:root --parents \
    ${TOBA_PROYECTO_DIR}/metadatos \
    ${TOBA_PROYECTO_DIR}/metadatos_compilados \
    /

COPY --from=src_dir --chown=${USER}:root www ${TOBA_PROYECTO_DIR}/www
COPY --from=src_dir --chown=${USER}:root php ${TOBA_PROYECTO_DIR}/php

COPY --from=src_dir --chown=${USER}:root --parents \
    bin \
    procesos \
    *.dist *.env *.ini *.json *.lock *.php VERSION \
    ${TOBA_PROYECTO_DIR}

COPY --chown=${USER}:www-data instalacion ${TOBA_INSTALACION_DIR}
COPY --chown=${USER}:www-data instalacion/entorno_toba.env ${TOBA_PROYECTO_DIR}

COPY --chown=${USER}:root bin /usr/local/bin
COPY --chown=${USER}:root config/toba-prod.conf ${TOBA_INSTALACION_DIR}/toba.conf
COPY --chown=${USER}:root config/php-prod.ini /etc/php81/conf.d/90-php.ini

RUN \
    chmod +x /usr/local/bin/* && \
    mkdir -p exportar logs temp && \
    chown -R ${USER}:root exportar logs temp www/img/comprobantes && \
    chmod -R g+w www/img/comprobantes && \
    ln -s ${TOBA_INSTALACION_DIR}/toba.conf /etc/apache2/conf.d/toba.conf && \
    ln -s /usr/local/bin/config-prod.sh /siu-entrypoint.d/00-config-prod.sh && \
    # Fix para las verificaciones del instalador
    ln -s /usr/sbin/httpd /usr/bin/apache2ctl

ENV ENTORNO_PRODUCCION=1
ENV TOBA_INSTANCIA=produccion

USER ${USER}
