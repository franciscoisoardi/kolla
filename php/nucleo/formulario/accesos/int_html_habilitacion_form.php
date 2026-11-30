<?php
    $fh = toba::memoria()->get_parametro('fh');
	
	if (is_null($fh) || empty($fh)) {
		return;
	}
    
    $config  = new formulario_controlador_config($fh);
    $config->set_editable(true);
    $config->set_usar_cache(false);

    $builder = new builder_internos();
    $config->set_vista_builder($builder);

	$formulario_controlador = new formulario_controlador();
	$formulario_controlador->set_configuracion($config);
	$formulario_controlador->procesar_request();