<?php

namespace SIU\Kolla\ManejadorSalidaKolla\Componentes\TiposPagina;

use SIU\ManejadorSalidaBootstrap\Componentes\TiposPagina\bootstrap_tp_normal;
use SIU\ManejadorSalidaBootstrap\bootstrap_config;

class kolla_tp_normal  extends bootstrap_tp_normal
{

    public function getInicioCuerpo()
    {
		$salida = \toba::output()->get('PaginaBasica')->getInicioCuerpo();
		$logo = bootstrap_config::getIsoLogo();
		$nombre = bootstrap_config::getLogoNombre();
        
        $desc = \toba::proyecto()->get_parametro('proyecto', 'descripcion');
        $alt = \toba::proyecto()->get_parametro('proyecto', 'nombre');
        
        $url = \toba::vinculador()->get_url(null, 2);
        
		$salida .=  "<div class='wrapper'>";
		$salida .=  "<header class='main-header'>
				<div class='logo hidden-xs'>
					<span class='logo-mini'>
						<a href='$url' title='$desc'><img alt='$alt' src='$logo' class='img-responsive'></a>
					</span>
					<a href='$url' title='$desc'><img alt='$desc' src='$nombre' class='img-responsive hidden-xs'></a>
				</div>
				<nav class='navbar navbar-static-top'>
					<div class='col-md-8 col-xs-4 no-padding'>
						<a href='#' class='sidebar-toggle' data-toggle='offcanvas' role='button'>
							<span class='sr-only'>Toggle navigation</span>
						</a>
						<span class='logo-mini visible-xs'>
							<a href='$url' title='$desc'><img alt='$desc' src='$logo' class='img-responsive '></a>
						</span>
						{$this->getContenidoNavBar()}
						
					</div>
					<div class='col-md-2 col-xs-6 pull-right' style='margin-top:10px'>";
		return $salida;
	}
}
