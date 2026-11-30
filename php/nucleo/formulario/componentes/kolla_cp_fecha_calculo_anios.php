<?php

class kolla_cp_fecha_calculo_anios extends kolla_comp_encuesta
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

        $nombre = $this->get_pregunta_nombre();

        if (isset($metadatos['respuestas'][0]['respuesta_valor'])) {
            $fecha = date_create_from_format('d/m/Y', $metadatos['respuestas'][0]['respuesta_valor']);
            $valor = date_format($fecha, 'Y-m-d');
        } else {
            $valor = null;
        }

        $html = "
            <label for='{$metadatos['id_html_componente']}' id='{$metadatos['id_html_label']}' class='mb-2 fw-semibold'>$nombre</label>
			<input id='{$metadatos['id_html_componente']}' name='{$metadatos['id_html_componente']}' ". $this->get_atributos()." value='$valor'";

        if (isset($metadatos['fecha_limite_inferior'])) {
        	$fecha_inf = date_create_from_format('Y-m-d', $metadatos['fecha_limite_inferior']);
        	$valor_inf = date_format($fecha_inf, 'Y-m-d');
        	$html .= "min='$valor_inf'";
        }

        if (isset($metadatos['fecha_limite_superior'])) {
        	$fecha_sup = date_create_from_format('Y-m-d', $metadatos['fecha_limite_superior']);
        	$valor_sup = date_format($fecha_sup, 'Y-m-d');
        	$html .= "max='$valor_sup'";
        }

        $html .= '>';

        return $html;
    }

}
?>