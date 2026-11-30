#!/bin/bash

info () {
    grep "_ENV=" compose.env
    grep "^UID=" compose.env
}

cd "$(dirname "${0}")"

FORMAT="${0} [dev|prod]"

if [[ ${#} == 0 ]]; then
    info
    exit 0
fi

if [[ ${#} != 1 || ${1} == "-h" || ${1} == "--help" || (${1} != "dev" && ${1} != "prod") ]]; then
    echo ${FORMAT}
    echo "${0}: ver el modo actual del proyecto"
    echo "${0} dev: configurar el proyecto para modo desarrollo"
    echo "${0} prod: configurar el proyecto para modo producción"
    exit 1
fi

sed -i "s/^\(.*_ENV=\)\(.*\)$/\1"${1}"/" compose.env
sed -i "s/^\(UID=\)\(.*\)$/\1"$(id -u)"/" compose.env

info
