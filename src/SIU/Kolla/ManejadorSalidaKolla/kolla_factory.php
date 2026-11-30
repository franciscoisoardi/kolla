<?php

namespace SIU\Kolla\ManejadorSalidaKolla;

use SIU\ManejadorSalidaBootstrap\bootstrap_factory;

class kolla_factory extends bootstrap_factory
{
    function getProvider()
    {
		return 'kolla';
	}
    
    function getPaginaNormal()
    {
		return 'SIU\Kolla\ManejadorSalidaKolla\Componentes\TiposPagina\kolla_tp_normal';
	}
    
}
