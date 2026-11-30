<?php

class kolla_cp_cuadro_simple extends kolla_comp_cuadro
{
    public function __construct($validador, $atributos, $clases)
    {
        parent::__construct($validador, $atributos, $clases);
    }   

    public function get_pre($id)
    {
        return "<div>";
    }

    public function get_opcion($id, $idencabezado, $clave, $valor, $seleccionada, $pregunta)
    {
        $checked = $seleccionada ? 'checked' : '';
        $required = $this->es_obligatoria() ? 'required' : '';

        return "<td><input $checked class='form-check-input' type='radio' id='{$id}option{$clave}' name='$id' value='$clave' $required></td>";
    }

    public function get_post($id)
    {
        return '</div>';
    }

    function get_imagen()
    {
        return $this->get_imagen_base64('radio_off.gif', true);    }

    function get_imagen_seleccionada()
    {
        return $this->get_imagen_base64('radio_on.gif', true);
    }

}
?>