<?php
    $encuesta = toba::memoria()->get_parametro('encuesta');
    $formulario = toba::memoria()->get_parametro('formulario');
    $habilitacion = toba::memoria()->get_parametro('habilitacion');
    $fh = toba::memoria()->get_parametro('fh');
    $estilo = toba::memoria()->get_parametro('estilo');

    $builder = new builder_internos();
    $formulario_controlador = new formulario_controlador();    

    if ($encuesta) {
        $config = new config_visualizar_encuesta($encuesta);
        $config->set_editable(true);
        $config->set_paginada(false);
        $config->set_anonima(false);
    } elseif ($formulario) {
        $config = new config_visualizar_form_definicion($formulario);
        $config->set_editable(true);
        $config->set_paginada(false);
    } elseif ($fh) {
        if (is_null($fh) || empty($fh) || is_null($habilitacion) || empty($habilitacion)) {
            return;
        }
        
        $datos_hab = toba::consulta_php('consultas_habilitaciones')->get_datos_habilitacion($habilitacion);
        
        $config  = new formulario_controlador_config($fh);
        $config->set_datos_habilitacion($datos_hab[0]);
        $config->set_editable(true);
    } else {
        toba::logger()->error('[ACCESO] Acceso de previsualización no válido');
        throw new toba_error('Acceso no válido');
    }

    // Estilo opcional para previsualizar (id de sge_encuesta_estilo), ej: &estilo=4
    if (isset($estilo) && ctype_digit((string) $estilo)) {
        if (toba::consulta_php('consultas_encuestas')->get_estilo($estilo)) {
            $config->set_estilo($estilo);
        } else {
            toba::logger()->warning("[ACCESO] Estilo de previsualizacion inexistente: $estilo");
        }
    }

    $config->set_vista_builder($builder);
    $formulario_controlador->set_configuracion($config);
    $formulario_controlador->procesar_request();