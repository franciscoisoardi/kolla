<?php

namespace SIU\Kolla\Instalador\Workflow;

use SIU\Instalador\Toba\Workflow\Instalacion;

/**
 * {@inheritdoc}
 */
class InstalacionKolla extends Instalacion
{

    /**
     * {@inheritdoc}
     */
    public function inicializarPasos()
    {
        return [
            new \SIU\Kolla\Instalador\Paso\ParametrizarKolla(),
            new \SIU\Instalador\Toba\Paso\ChequearDependenciasToba(),
            new \SIU\Instalador\Toba\Paso\InstalarToba(),
            new \SIU\Instalador\Toba\Paso\InstalarProyectoToba(),
            new \SIU\Kolla\Instalador\Paso\ConfigurarFinalInstalacionKolla(),
        ];
    }

}