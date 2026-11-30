<?php

class kolla_cp_textarea extends kolla_cp_input
{
	public function __construct($validador, $atributos, $clases)
	{
		parent::__construct($validador, $atributos, $clases);
	}
	
	function get_html($metadatos)
	{
		$this->metadatos = $metadatos;

		$valor = $metadatos['respuestas'][0]['respuesta_valor'];

		$nombre = $this->get_pregunta_nombre();

		$html = "<label for='{$metadatos['id_html_componente']}' id='{$metadatos['id_html_label']}' class='mb-2 fw-semibold'>{$nombre}</label>";
		
		$html .= "<textarea id='{$metadatos['id_html_componente']}' name='{$metadatos['id_html_componente']}' ".$this->get_atributos().">$valor</textarea>"; 

		return $html;
	}
	
	public function get_pre_pdf($completar_impreso = true)
	{
	    $salida = '';

	    // Si no es para completar de manera impresa, el "texto libre" va a ocupar solo el espacio que implique su correspondiente respuesta.
	    if ($completar_impreso) {
            $salida = '<td style="border-top: 1px solid #EEEEEE; border-bottom: 1px solid #EEEEEE; border-right: 1px solid #EEEEEE; border-left: 1px solid #EEEEEE;" width="100%" height="150px">';
        } else {
	        $salida = '<td style="border-top: 1px solid #EEEEEE; border-bottom: 1px solid #EEEEEE; border-right: 1px solid #EEEEEE; border-left: 1px solid #EEEEEE;" width="100%">';
        }

		return $salida;
	}
	
	public function get_post_pdf()
	{
		return '</td>';
	}
	
}
?>