<?php
/**
 * No reconoce clases y atributos por el momento
 */
class kolla_cp_check extends kolla_comp_opciones
{
    public function __construct($validador, $atributos, $clases)
    {
        parent::__construct($validador, $atributos, $clases);
    }

    public function get_pre($id) {}

    public function get_opcion($id, $idencabezado, $clave, $valor, $seleccionada, $visualizacion_horizontal = 'N', $visualizacion_interruptor='N')
    {
        $checked = $seleccionada ? 'checked' : '';
        $required = $this->es_obligatoria() ? 'required' : '';
        
        $clases = [];
        if ($visualizacion_horizontal == 'S') {
            $clases[] = 'form-check-inline';
        } 
        
        if ($visualizacion_interruptor == 'S') {
            $clases[] = 'form-switch';
        }
        
        $clases = implode(' ', $clases);
        
        $html = "<div class='form-check $clases'>";
        $html .= "<input id='{$id}.{$clave}' 
                         class='form-check-input'
                         type='checkbox' 
                         $checked 
                         name='{$id}[]' 
                         value='$clave' 
                         $required
                        >";
                         
        $html .="<label class='form-check-label' for='{$id}.{$clave}'>$valor</label>";
        
        $html .= "</div>";

        return $html;
    }

    public function get_post($id) {}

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