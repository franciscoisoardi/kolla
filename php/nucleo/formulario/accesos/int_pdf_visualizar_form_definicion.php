<?php
    $fila = toba::memoria()->get_parametro('fila');
    $clave_fila = toba_ei_cuadro::recuperar_clave_fila(38000848, $fila);

    toba::memoria()->set_dato_operacion('es_definicion', true);

    if (empty($clave_fila)) {
        return;
    }

    $config = new config_visualizar_form_definicion($clave_fila['formulario']);
    $builder = new builder_pdf();
    $formulario_controlador = new formulario_controlador();

    $config->set_vista_builder($builder);
    $config->set_usar_cache(false);
    $formulario_controlador->set_configuracion($config);
    $formulario_controlador->procesar_request();
?>