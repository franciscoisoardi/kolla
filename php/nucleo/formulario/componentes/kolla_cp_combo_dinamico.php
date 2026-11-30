<?php

/**
 * Esta clase crea un combo vacío para usar en conjunto con el popup de localidad.
 * De esta manera, se completa dicho combo dinámicamente de acuerdo a la localidad
 * seleccionada. Este tipo de componente no es visible al usuario al momento de
 * crear una pregunta.
 *
 * @author Germán
 */

class kolla_cp_combo_dinamico extends kolla_cp_combo
{

    function get_html($metadatos)
	{
        $this->metadatos = $metadatos;
        
        if ($metadatos['localidad'] == '') {
            $metadatos['respuestas'] = [];
            return parent::get_html($metadatos);
        }
        
        $respuesta = $this->get_respuesta_combo($metadatos['respuestas']);
        $codigos_postales = consultas_mug::get_codigo_postal($metadatos['localidad']);

        $codigos = [];
        
        if (!empty($codigos_postales)) {
            foreach ($codigos_postales as $key => $value) {
                $codigos[$key]['respuesta']       =  $value['id'];
                $codigos[$key]['respuesta_valor'] =  $value['codigo_postal'];
                
                if ($value['id'] == $respuesta) {
                    $codigos[$key]['sel'] =  'S';
                }
            }
        }
        
        $metadatos['respuestas'] = $codigos;

        return parent::get_html($metadatos);
	}
    
    function get_respuesta_combo($respuestas)
    {
        foreach ($respuestas as $key => $value) {
            if (isset($value['sel']) && $value['sel'] == 'S') {
                return $value['respuesta'];
            }
        }
        
        return null;
    }


    function get_pdf($respuestas, $imprimir_respuestas_completas = false, $respuestas_diferidas = null, $completar_impreso = true, $componenteid = null, $respuestas_cuadro = [])
	{
        $pdf = $this->get_pre_pdf();
        
        foreach ($respuestas as $respuesta) {
            if (isset($respuesta['sel']) && $respuesta['sel'] == 'S') {
                $pdf .= $respuesta['respuesta_valor'];
            }
        }
        
        $pdf .= $this->get_post_pdf();

		return $pdf;
	}
    
}
?>