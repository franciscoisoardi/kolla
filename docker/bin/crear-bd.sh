#!/bin/bash

FLAGS_INSTALADOR="--crear-db --no-interaction --no-progress --log-output -vvv"

instalador docker:db-inicializar ${FLAGS_INSTALADOR}
