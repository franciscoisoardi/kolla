<?php

namespace SIU\Kolla\Instalador\Paso;

use SIU\Instalador\Toba\Paso\MigrarProyectoToba;

class MigrarProyectoKolla extends MigrarProyectoToba
{

    protected function run()
    {
        $parametros_cargar = $this->parametros['toba'];
        $parametros_cargar['proyecto'] = $this->proyecto;

        $this->tobaComando()->cargarProyecto($parametros_cargar);
        
        $parametros = $this->parametros['db_proyecto'];
        $parametros['proyecto'] = $this->proyecto;
        
        $this->migrarProyectoKolla($parametros);

        if ($this->parametros['toba']['alias_proyecto'] == '/') {
            $this->fixInstalacionSinAlias();
        }

        $this->compilarMetadatos();

        $this->generarTempProyectos();

        $this->generarTempPublico();

        $this->tobaConfig()->configurarWebServerIni($this->forzar_https);

        $this->tobaComando()->autoloadProyecto($parametros);

        $this->tobaConfig()->configurarRestHooks($this->parametros_resthooks);
    }

    function migrarProyectoKolla($parametros)
    {
        $actualizar_proyecto = [
            'proyecto',
            'migrar',
            '-p', $parametros['proyecto'],
            '-i', $this->instancia,
            '-a', '1',
            '--base-nombre', $parametros['dbname'],
            '--base-schema', $parametros['schema'],
            '--desde', $this->getContexto()->get('proyecto_version_anterior')
        ];
        
        $this->ejecutarComandoToba($actualizar_proyecto, 'Migrando el proyecto '.$parametros['proyecto'], 10);

        $this->generarLogsProyecto($parametros['proyecto']);
    }
    
}