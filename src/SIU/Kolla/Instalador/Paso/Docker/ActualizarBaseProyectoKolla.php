<?php

namespace SIU\Kolla\Instalador\Paso\Docker;

use SIU\Instalador\Toba\Paso\Docker\ActualizarBaseProyectoToba;

/**
 * {@inheritdoc}
 */
class ActualizarBaseProyectoKolla extends ActualizarBaseProyectoToba
{
    protected function run()
    {
        $parametros_cargar = $this->parametros['db_proyecto'];
        $parametros_cargar['proyecto'] = $this->proyecto;

        $this->migrarProyectoKolla($parametros_cargar);
    }

    function migrarProyectoKolla($parametros)
    {
        $actualizar_proyecto = [
            'proyecto',
            'migrar',
            '-p',
            $parametros['proyecto'],
            '-i', $this->instancia,
            '-a',
            '1',
            '--base-nombre', $parametros['dbname'],
            '--base-schema', $parametros['schema'],
            '--desde', $this->getContexto()->get('proyecto_version_anterior')
        ];

        $this->ejecutarComandoToba($actualizar_proyecto, 'Migrando el proyecto ' . $parametros['proyecto'], 10);
    }
}
