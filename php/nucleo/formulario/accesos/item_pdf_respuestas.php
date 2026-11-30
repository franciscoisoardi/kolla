<?php

$cuadro_fuente = 200000043;
$fila = toba::memoria()->get_parametro('fila');

$clave_fila = toba_ei_cuadro::recuperar_clave_fila($cuadro_fuente, $fila);
$encuestado = consultas_usuarios::get_codigo_encuestado(toba::usuario()->get_id());
$habilitacion = consultas_habilitaciones::get_datos_habilitacion_x_form_hab($clave_fila['formulario']);

toba::memoria()->set_dato_operacion('kolla_habilitacion_descripcion', $habilitacion['descripcion']);
toba::memoria()->set_dato_operacion('usuario_encuestado', toba::usuario()->get_id());

require_once 'int_pdf_respuestas.php';
