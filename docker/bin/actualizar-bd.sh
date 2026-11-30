#!/bin/bash

# El instalador no sustituye las referencias a variables de entorno
envsubst-toba-ini.sh ${TOBA_INSTALACION_DIR}/i__${TOBA_INSTANCIA}/instancia.ini

FLAGS_INSTALADOR="--no-interaction --no-progress --sin-mantenimiento --log-output"

instalador docker:db-actualizar -p /tmp/exportar/kolla-${KOLLA_IMAGE_VERSION_ANTERIOR} ${FLAGS_INSTALADOR}
