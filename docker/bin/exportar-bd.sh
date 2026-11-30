#!/bin/bash

# El instalador no sustituye las referencias a variables de entorno
envsubst-toba-ini.sh ${TOBA_INSTALACION_DIR}/i__${TOBA_INSTANCIA}/instancia.ini

mkdir -p /tmp/exportar

FLAGS_INSTALADOR="--no-interaction --sin-mantenimiento --no-progress --log-output -vvv"

instalador instalacion:exportar -d /tmp/exportar ${FLAGS_INSTALADOR}
