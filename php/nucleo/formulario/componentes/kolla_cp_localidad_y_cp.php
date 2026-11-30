<?php

class kolla_cp_localidad_y_cp extends kolla_comp_encuesta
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
			$respuesta_desc = $res[0]['nombre'];
		} else {
			$respuesta_id = null;
			$respuesta_desc = null;
		}
		
		$action = isset($this->atributos['disabled']) ? 'disabled' : "onClick='f_localidad.get_localidad({$metadatos['id_html_componente']}, desc_{$metadatos['id_html_componente']})'";
		$nombre = $this->get_pregunta_nombre();
		$required = $this->es_obligatoria() ? 'required': '';

		$html = "
				<label for='{$metadatos['id_html_componente']}' id='{$metadatos['id_html_label']}' class='mb-2 fw-semibold'>{$nombre}</label>

				<div class='input-group'>
                    <span class='input-group-text'>
                        <a href='#form_localidades' id='boton_{$metadatos['id_html_componente']}' role='button' class='btn btn-sm input-group-addon boton_localidad' $action><i class='bi bi-search'></i></a>
                    </span>

                    <input type='text' id='desc_{$metadatos['id_html_componente']}' name='desc_{$metadatos['id_html_componente']}' class='form-control pertenece_localidad' value='$respuesta_desc' disabled>

                    <input type='hidden' id='{$metadatos['id_html_componente']}' name='{$metadatos['id_html_componente']}' class='localidad_y_cp' value='$respuesta_id' $required>
					<div class='invalid-feedback'></div>
				</div>";
		
		return $html;
	}

	/**
	 * Actualmente nunca se activa la opción de diferidas para este componente 
	 * porque al builder solo llega la elegida y no todo el conjunto de opciones
	 */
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