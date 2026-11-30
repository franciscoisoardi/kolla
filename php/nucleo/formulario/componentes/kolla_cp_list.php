<?php
class kolla_cp_list extends kolla_comp_opciones
{
    public function __construct($validador, $atributos, $clases)
    {
        parent::__construct($validador, $atributos, $clases);
    }

    public function get_pre($id)
    {
        $required = $this->es_obligatoria() ? 'required' : '';
        
        return "<select multiple='multiple' size='3' id='$id' name='{$id}[]' class='form-select' $required aria-label='size 3 select example'>";
    }

    public function get_opcion($id, $idencabezado, $clave, $valor, $seleccionada)
    {
        $selected = $seleccionada ? 'selected' : '';
        return "<option value='$clave' $selected ".$this->get_atributos().">$valor</option>";
    }

    public function get_post($id)
    {
        $html = "</select>";
        $html .="<div class='invalid-feedback'></div>";
        return $html;
    }

    function get_imagen()
    {
        return $this->get_imagen_base64('check_off.gif', true);
    }

    function get_imagen_seleccionada()
    {
        return $this->get_imagen_base64('check_on.gif', true);
    }
	
}
?>