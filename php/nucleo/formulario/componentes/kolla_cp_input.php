<?php

class kolla_cp_input extends kolla_comp_encuesta
{
	function __construct($validador, $atributos, $clases)
	{
		parent::__construct($validador, $atributos, $clases);
	}

	function validar_respuesta($respuestas, $es_obligatorio)
	{
		if (isset($respuestas[0])) {
			$valor = $respuestas[0]['respuesta_valor'];
			if ($valor == '') {
				if ($es_obligatorio) {
					return 'El campo es obligatorio';
				} else {
					return true;
				}
			}
            
            if (!is_null($this->validador)) {
                return $this->validador->validar($valor); //no es vacio, se valida sea o no oblig.
            } else {
                return true;
            }
		} else {
            kolla::logger()->debug('No esta seteado respuestas[0]');
			if ($es_obligatorio) return 'El campo es obligatorio';
                return true;
		} 
	}
	
	function get_html($metadatos)
	{
		$this->metadatos = $metadatos;

		$solo_lectura = $metadatos['es_dependiente']; // Si es dependiente, se pone como solo lectura

		// @todo revisar este acceso potencialmente problemático
		$valor = $metadatos['respuestas'][0]['respuesta_valor'];
        $readonly = $solo_lectura ? 'readonly' : '';

		$nombre = $this->get_pregunta_nombre();
                
		$html = "
			<label for='{$metadatos['id_html_componente']}' id='{$metadatos['id_html_label']}' class='mb-2 fw-semibold'>{$nombre}</label>
			<input id='{$metadatos['id_html_componente']}' name='{$metadatos['id_html_componente']}' ". $this->get_atributos()." value='$valor' $readonly>";
		
		$html .= '<div class="invalid-feedback"></div>';

		return $html;
	}
	
}
?>