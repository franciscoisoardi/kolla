<?php

namespace SIU\Kolla\Instalador\Workflow;

use SIU\Instalador\Toba\Workflow\Reconfiguracion;

/**
 * {@inheritdoc}
 */
class ReconfiguracionKolla extends Reconfiguracion
{
     /**
     * {@inheritdoc}
     */
    public function inicializarPasos()
    {
        $pasos = [
            'parametrizar' => new \SIU\Kolla\Instalador\Paso\ParametrizarKolla(),
            'chequear' => new \SIU\Instalador\Toba\Paso\ChequearDependenciasToba(),
            'resguardar' => new \SIU\Instalador\Toba\Paso\ResguardarInstalacionToba(),
            'reconfigurar' => new \SIU\Instalador\Toba\Paso\ReconfigurarToba(),
        ];

        if ($this->io()->isNoResguardarConfig()) {
            unset($pasos['resguardar']);
        }

        return $pasos;
    }
}