<?php

class kolla_cp_deslizador extends kolla_comp_opciones
{
    
    function get_html($metadatos)
    {
        $this->metadatos = $metadatos;
        
        $requeridos = ['minimo_selecciones', 'maximo_selecciones', 'intervalo_salto'];

        $faltantes = array_diff($requeridos, array_keys($metadatos));

        if ($faltantes) {
            throw new toba_error(
                "Faltan definir parámetros para crear el componente: " . implode(', ', $faltantes)
            );
        }

        $nombre = $this->get_pregunta_nombre();

        $valor = isset($metadatos['respuestas'][0]['respuesta_valor']) ? $metadatos['respuestas'][0]['respuesta_valor']:'';
        $name = "num_{$metadatos['id_html_componente']}";

        echo "<label for='{$metadatos['id_html_componente']}' id='{$metadatos['id_html_label']}' class='mb-2 fw-semibold'>{$nombre}</label>";

        echo "
            <div class='deslizador'>

                <div class='row'>

                    <div class='col-11'>
                        <input type='range' value='$valor' digits='true' class='form-range' min='{$metadatos['minimo_selecciones']}' max='{$metadatos['maximo_selecciones']}' id='{$metadatos['id_html_componente']}' name='{$metadatos['id_html_componente']}' step='{$metadatos['intervalo_salto']}' oninput='{$name}.value = this.value;$(\"#hidden_{$metadatos['id_html_componente']}\").val(this.value)'/>
                        <input type='hidden' id='hidden_{$metadatos['id_html_componente']}' name='{$metadatos['id_html_componente']}' value='$valor' >
                    </div>

                    <div class='col-1 is-invalid'>
                        <output id='$name' name='{$name}'>$valor</output>
                    </div>

                    <div class='invalid-feedback'></div>
        
                </div>
            </div>";
    }
    
    public function get_pre($id) {}

    public function get_post($id) {}

    public function get_opcion($id, $idencabezado, $clave, $valor, $seleccionada) {}

    
}