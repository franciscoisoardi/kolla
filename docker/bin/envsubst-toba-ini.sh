#!/bin/bash

(rm ${1} && sed 's/\$env(\([^)]*\))\$/$\1/g' | envsubst >${1}) <${1}
