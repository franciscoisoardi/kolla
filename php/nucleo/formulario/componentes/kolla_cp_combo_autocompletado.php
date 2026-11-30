<?php
class kolla_cp_combo_autocompletado extends kolla_comp_opciones
{
    protected $existe_seleccion = false;

    function __construct($validador, $atributos, $clases)
    {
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
        $seleccion = !$this->existe_seleccion ? 'selected' : '';
		
        $atributos = $this->get_atributos();

        return "<select id='$id' name='$id' $atributos>
                    <option $seleccion value=''></option>";
		
    }

    public function get_opcion($id, $idencabezado, $clave, $valor, $seleccionada)
    {
        $selected = $seleccionada ? 'selected' : '';
        return '<option '.$selected.' value="'.$clave.'">'.$valor.'</option>';
    }

    public function get_post($id)
    {
        return '</select> <div class="invalid-feedback"></div>';
    }

}
?>
