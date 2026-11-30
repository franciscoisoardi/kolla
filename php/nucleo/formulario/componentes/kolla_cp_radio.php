<?php
class kolla_cp_radio extends kolla_comp_opciones
{	
    function __construct($validador, $atributos, $clases)
    {
        parent::__construct($validador, $atributos, $clases);
    }

    function get_pre($id)
    {
    }

    function get_post($id)
    {
    }

    function get_opcion($id, $idencabezado, $clave, $valor, $seleccionada, $visualizacion_horizontal = 'N')
    {
        $checked = $seleccionada ? 'checked' : '';
        $horizontal = $visualizacion_horizontal == 'S' ? "form-check-inline" : "";
        
        $html  = "<div class='form-check $horizontal'>";
        $html .= "<input class='form-check-input' $checked id='$id$clave' name='$id' value='$clave' ".$this->get_atributos().">";
        $html .= "<label class='form-check-label' for='$id$clave'> $valor </label>";
        $html .= "</div>";
        
        return $html;
    }
	
}
?>