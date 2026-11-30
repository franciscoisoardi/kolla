<?php

namespace SIU\Kolla\Instalador\Workflow;

use SIU\Instalador\Toba\Workflow\InstalacionEnDocker;

class InstalacionEnDockerKolla extends InstalacionEnDocker
{
    public function inicializarPasos()
    {
        $pasos = [
            new \SIU\Instalador\Toba\Paso\ParametrizarToba(),
        ];

        switch ($this->io()->getCommandName()) {
            case 'docker:db-inicializar':
                {
                    if (! $this->io()->isSoloDbNegocio()) {
                        $pasos[] = new \SIU\Instalador\Toba\Paso\Docker\InicializarBaseToba();
                    }
                    $pasos[] = new \SIU\Instalador\Toba\Paso\Docker\InicializarBaseProyectoToba();
                    break;
                }
            case 'docker:db-actualizar':
                {
                    if (! $this->io()->isSoloDbNegocio()) {
                        $pasos[] = new \SIU\Kolla\Instalador\Paso\VerificarProyectoKollaExistente();
                        $pasos[] = new \SIU\Instalador\Toba\Paso\Docker\RestablecerConfiguracionAnterior();
                        $pasos[] = new \SIU\Instalador\Toba\Paso\Docker\ActualizarBaseToba();
                    }
                    $pasos[] = new \SIU\Kolla\Instalador\Paso\PreMigrarProyectoKolla();
                    $pasos[] = new \SIU\Kolla\Instalador\Paso\Docker\ActualizarBaseProyectoKolla();
                    $pasos[] = new \SIU\Kolla\Instalador\Paso\PostMigrarProyectoKolla();
                    break;
                }
            default:
                {
                    break;
                }
        }


        return $pasos;
    }
}