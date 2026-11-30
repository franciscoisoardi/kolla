<?php

class kolla_cp_localidad extends kolla_comp_encuesta
{
	protected $separador_localidad = '|||';

	public function __construct($validador, $atributos, $falta)
	{
		parent::__construct($validador, $atributos, $falta);
	}
		
	function get_html($metadatos)
	{
		$this->metadatos = $metadatos;

		$valor = $metadatos['respuestas'][0]['respuesta_valor'];
	
		if ($valor != '') {
			$resp = explode($this->separador_localidad, $valor);
			$respuesta_id = $resp[0];
			$res = catalogo::consultar('dao_encuestas', 'get_localidad', [$respuesta_id]);
			$respuesta_desc = $res['nombre'];
		} else {
			$respuesta_id = null;
			$respuesta_desc = null;
		}
		
		$action = isset($this->atributos['disabled']) ? 'disabled' : "onClick='f_localidad.get_localidad({$metadatos['id_html_componente']}, desc_{$metadatos['id_html_componente']})'";

		$nombre = $this->get_pregunta_nombre();
		$required = $this->es_obligatoria() ? 'required': '';
		
		$html= "
				<label id='{$metadatos['id_html_label']}' class='control-label col-sm-12 fw-semibold mb-2'>{$nombre}</label>

				<div class='input-group'>
                    <span class='input-group-text'>
                        <a href='#form_localidades' id='boton_{$metadatos['id_html_componente']}' role='button' class='btn btn-sm input-group-addon boton_localidad' $action><i class='bi bi-search'></i></a>
                    </span>

	 			    <input type='text' id='desc_{$metadatos['id_html_componente']}' name='desc_{$metadatos['id_html_componente']}' class='form-control pertenece_localidad' value='$respuesta_desc' disabled>
                   
                    <input type='hidden' onchange='ValidarLocalidad({$metadatos['id_html_componente']})' id='{$metadatos['id_html_componente']}' name='{$metadatos['id_html_componente']}' class='localidad form-control' value='$respuesta_id' $required>
					<div class='invalid-feedback'></div>
				</div>";
		
		return $html;
	}

	function get_pdf($respuesta, $imprimir_respuestas_completas = false, $respuestas_diferidas = null, $completar_impreso = true, $componenteid = null, $respuestas_cuadro = [])
	{
		$respuesta_desc	 = isset($respuestas_diferidas) ? '('.$respuestas_diferidas.') ' : '';
		$respuesta_valor = $respuesta[0]['respuesta_valor'];
		
		if ($respuesta_valor != '') {
			$res = catalogo::consultar('dao_encuestas', 'get_localidad', [$respuesta_valor]);
			$respuesta_desc = $res['nombre'];
		}
		
		return $this->get_pre_pdf($completar_impreso).$respuesta_desc.$this->get_post_pdf();
	}
	
}
?>