<?php

namespace SIU\Kolla\Instalador\Workflow;

use SIU\Instalador\Toba\Workflow\Instalacion;

class VerificarUsuariosArai extends Instalacion
{
    /**
     * {@inheritdoc}
     */
    public function getDescripcionInicio()
    {
        $descripcion = <<<'DESCRIPCION'
Bienvenido al proceso para verificación de identificadores de usuarios aceptados por Arai Usuarios del proyecto %1$s.
 Se verificaran los identificadores de usuarios utilizados en Kolla/Toba. Si existen errores tendrá la posibilidad
 de corregirlos.

DESCRIPCION;

        return sprintf($descripcion, $this->config()->getProyectoNombre());
    }

    /**
     * {@inheritdoc}
     */
    public function getDescripcionFin()
    {
        $descripcion = <<<'DESCRIPCION'
Se ha finalizado el proceso verificación de identificadores de usuarios del proyecto %1$s.

DESCRIPCION;

        return sprintf($descripcion, $this->config()->getProyectoNombre());
    }

    /**
     * {@inheritdoc}
     */
    public function inicializarPasos()
    {
        return [
            new \SIU\Instalador\Toba\Paso\RecomendacionInicial(),
            new \SIU\Instalador\Toba\Paso\ParametrizarToba(),
            new \SIU\Kolla\Instalador\Paso\VerificarUsuariosArai()
        ];
    }
}
