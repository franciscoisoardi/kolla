<?php

namespace SIU\Kolla\Instalador\Consola;

use Symfony\Component\Console\Input\InputOption;
use SIU\Instalador\Consola\ComandoWorkflow;

class ComandoVerificarUsuariosArai extends ComandoWorkflow
{
    protected function configure()
    {
        $this
            ->setName('proyecto:verificar-usuarios-arai')
            ->setDescription('Verificación y actualización de identificadores de usuarios en Kolla/Toba')
        ;

        $this
            ->addOption(
                'no-progress',
                null,
                InputOption::VALUE_NONE,
                'No genera barras de progreso',
                null
            );

        $this
            ->addOption(
                'log-output',
                null,
                InputOption::VALUE_NONE,
                'Redirige la salida a la consola',
                null
            );
    }
}
