#!/bin/bash

if [ ! -d vendor ]; then
    composer install --no-interaction
fi

mkdir -p ${TOBA_INSTALACION_DIR} exportar logs temp
cp -rf docker/instalacion/* ${TOBA_INSTALACION_DIR}
cp -f docker/config/toba-dev.conf ${TOBA_INSTALACION_DIR}/toba.conf

ln -sf ${TOBA_INSTALACION_DIR}/toba.conf /etc/apache2/conf.d/toba.conf

# El instalador no sustituye las referencias a variables de entorno
envsubst-toba-ini.sh ${TOBA_INSTALACION_DIR}/cache.ini

# El instalador no sustituye las referencias a variables de entorno
envsubst-toba-ini.sh ${TOBA_INSTALACION_DIR}/i__${TOBA_INSTANCIA}/instancia.ini

# Toba no sustituye las referencias a variables de entorno
envsubst-toba-ini.sh ${TOBA_INSTALACION_DIR}/i__${TOBA_INSTANCIA}/p__${TOBA_PROYECTO}/rest/servidor_usuarios.ini
