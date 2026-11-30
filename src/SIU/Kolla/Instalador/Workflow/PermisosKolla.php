<?php

namespace SIU\Kolla\Instalador\Workflow;

use SIU\Instalador\Toba\Workflow\Permisos;

/**
 * {@inheritdoc}
 */
class PermisosKolla extends Permisos
{
 
    /**
     * {@inheritdoc}
     */
    public function inicializarPasos()
    {
        return [
            new \SIU\Kolla\Instalador\Paso\ParametrizarKolla(),
            new \SIU\Kolla\Instalador\Paso\CorregirPermisosKolla(),
        ];
    }
}