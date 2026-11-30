<?php
   	$seleccion = toba_ei_cuadro::recuperar_clave_fila('45000038', toba::memoria()->get_parametro('fila'));

	if (is_null($seleccion)) {
		return;
	}
	
	$config = new config_visualizar_encuesta($seleccion['encuesta']);
	$builder = new builder_internos();	
	$formulario_controlador = new formulario_controlador();	
	
	$config->set_vista_builder($builder);
	$config->set_editable(true);
	$config->set_paginada(false);
	$config->set_anonima(false);
    $config->set_usar_cache(false); // Forzamos no usar cache para visualizar
	$formulario_controlador->set_configuracion($config);
	$formulario_controlador->procesar_request();
