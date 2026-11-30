<?php
	$cuadro_fuente = 38000911;
	$fila = toba::memoria()->get_parametro('fila');
   	$clave_fila = toba_ei_cuadro::recuperar_clave_fila($cuadro_fuente, $fila);
	$datos_encuestado = consultas_usuarios::get_encuestado_por_usuario($clave_fila['usuario_encuestado']);
    $habilitacion = consultas_habilitaciones::get_datos_habilitacion_x_form_hab($clave_fila['formulario']);
        
    toba::memoria()->set_dato_operacion('kolla_habilitacion_descripcion', $habilitacion['descripcion']);
    toba::memoria()->set_dato_operacion('usuario_encuestado', $clave_fila['usuario_encuestado']);
    toba::memoria()->set_dato_operacion('fecha', $clave_fila['fecha_salida_pdf']);
        
	$encuestado = $datos_encuestado['encuestado'];
	require_once 'int_pdf_respuestas.php';
