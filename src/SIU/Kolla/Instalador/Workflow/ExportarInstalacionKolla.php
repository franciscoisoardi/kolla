<?php

namespace SIU\Kolla\Instalador\Workflow;

use SIU\Instalador\Toba\Workflow\ExportarInstalacion;

class ExportarInstalacionKolla extends ExportarInstalacion
{
    
    /**
     * {@inheritdoc}
     */
    public function inicializarPasos()
    {
        
        return [
            new \SIU\Instalador\Toba\Paso\RecomendacionInicial(),
            new \SIU\Kolla\Instalador\Paso\ParametrizarKolla(),
            new \SIU\Instalador\Toba\Paso\VerificarProyectoActual(),
            new \SIU\Kolla\Instalador\Paso\ExportarInstalacionKolla()
        ];
    }
}
