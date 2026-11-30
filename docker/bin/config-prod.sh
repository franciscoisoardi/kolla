#!/bin/bash

# El instalador no sustituye las referencias a variables de entorno
envsubst-toba-ini.sh ${TOBA_INSTALACION_DIR}/cache.ini

# El instalador no sustituye las referencias a variables de entorno
envsubst-toba-ini.sh ${TOBA_INSTALACION_DIR}/i__${TOBA_INSTANCIA}/instancia.ini

# Toba no sustituye las referencias a variables de entorno
envsubst-toba-ini.sh ${TOBA_INSTALACION_DIR}/i__${TOBA_INSTANCIA}/p__${TOBA_PROYECTO}/rest/servidor_usuarios.ini

toba proyecto compilar_perfiles
