<?php
class kolla_cp_combo extends kolla_comp_opciones
{
	protected $existe_seleccion = false;

	function __construct($validador, $atributos, $clases)
	{
		$clases[] = 'form-select';
		parent::__construct($validador, $atributos, $clases);
	}

	function get_html($metadatos)
	{
		$this->metadatos = $metadatos;
		$this->existe_seleccion = false;

		foreach ($metadatos['respuestas'] as $respuesta) {
			$seleccionada = (isset($respuesta['sel']) && $respuesta['sel'] == 'S');
			$this->existe_seleccion |= $seleccionada;
		}

		return parent::get_html($metadatos);
	}

	public function get_pre($id)
	{
		$html = '';
        
        $seleccion = !$this->existe_seleccion ? 'selected' : '';
        
		$html .= "<option $seleccion value=''>-- Seleccione --</option>";
		
		$atributos = $this->get_atributos();

		return "<select id='$id' name='$id' $atributos>$html";
		
	}

	public function get_opcion($id, $idencabezado, $clave, $valor, $seleccionada)
	{
		$selected = $seleccionada ? 'selected' : '';
		return '<option '.$selected.' value="'.$clave.'">'.$valor.'</option>';
	}

	public function get_post($id)
	{
	    $html = "</select>";
	    $html .="<div class='invalid-feedback'></div>";
		return $html;
	}

}
?>