<?php

namespace SIU\Kolla\Instalador\Paso;

use SIU\Instalador\Toba\Paso\ConfigurarFinalInstalacionToba;
use SIU\Kolla\Instalador\Paso\KollaConfiguracion;

class ConfigurarFinalInstalacionKolla extends ConfigurarFinalInstalacionToba
{
    protected $parametros_cache;

    protected function run()
    {
        $this->kollaConfig()->configurarCache($this->parametros_cache);

        parent::run();
    }

    protected function kollaConfig()
    {
        $this->inicializarVariablesContexto();

        $this->conf = new KollaConfiguracion($this);

        return $this->conf;
    }

    public function inicializarVariablesContexto()
    {
        parent::inicializarVariablesContexto();

        $this->parametros_cache = $this->getContexto()->get('parametros.cache');
    }

}
