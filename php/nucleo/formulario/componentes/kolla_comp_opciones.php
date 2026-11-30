<?php

abstract class kolla_comp_opciones extends kolla_comp_encuesta
{

    function __construct($validador, $atributos, $clases)
    {
        parent::__construct($validador, $atributos, $clases);
    }
	
    abstract function get_pre($id);
    abstract function get_opcion($id, $idencabezado,$clave, $valor, $seleccionada);
    abstract function get_post($id);

    function get_html(array $metadatos)
    {
        $this->metadatos = $metadatos;

        $nombre = $this->get_pregunta_nombre();

        echo "<label for='{$metadatos['id_html_componente']}' id='{$metadatos['id_html_label']}' class='mb-2 fw-semibold'>{$nombre}</label>";
        
        if ($metadatos['expandir_ayuda'] && isset($metadatos['ayuda'])) {
            echo "<div class='col-sm-12 help-block fst-italic fs-6 fw-light'><i class='bi bi-question-octagon'></i> $metadatos[ayuda]</div>";
        }

        $html =  $this->get_pre($metadatos['id_html_componente']);
        
        $es_radio = $this instanceof kolla_cp_radio;
        $es_check = $this instanceof kolla_cp_check;

        if ($es_radio || $es_check) {
            $html .= '<div class="opciones">';
        }
        
        foreach($metadatos['respuestas'] as $respuesta) :
            $clave = $respuesta['respuesta'];
            $valor = $respuesta['respuesta_valor'];
            $seleccionada = (isset($respuesta['sel']) && $respuesta['sel'] == 'S');
            
            if ($es_radio) {
                $html.= $this->get_opcion($metadatos['id_html_componente'], $metadatos['id_html_label'], $clave, $valor, $seleccionada, $metadatos['visualizacion_horizontal']);
            } elseif ($es_check) {
                $html.= $this->get_opcion($metadatos['id_html_componente'], $metadatos['id_html_label'], $clave, $valor, $seleccionada, $metadatos['visualizacion_horizontal'], $metadatos['visualizacion_interruptor']);
            } else {
                $html.= $this->get_opcion($metadatos['id_html_componente'], $metadatos['id_html_label'], $clave, $valor, $seleccionada);
            }
        endforeach;

        if ($es_radio || $es_check) {
            $html .= '</div>';
        }
        
        $html .= '<div class="mensaje is-invalid"><div class="invalid-feedback"></div></div>'; 
        $html .= $this->get_post($metadatos['id_html_componente']);
        
        return $html;
    }

    public function get_pre_pdf($completar_impreso = true)
    {
        return parent::get_pre_pdf($completar_impreso).'<table>';
    }

    public function get_post_pdf()
    {
        return '</table>'.parent::get_post_pdf();
    }

    protected function get_imagen()
    {
        return $this->get_imagen_base64('radio_off.gif', true);
    }

    protected function get_imagen_seleccionada()
    {
        return $this->get_imagen_base64('radio_on.gif', true);
    }

    function get_pdf($respuestas, $imprimir_respuestas_completas = false, $respuestas_diferidas = null, $completar_impreso = true, $componenteid = null, $respuestas_cuadro = [])
    {
        $pdf  = $this->get_pre_pdf();
        $pdf .= isset($respuestas_diferidas) ? '<b>('.$respuestas_diferidas.")</b> " : '';

        if (!$imprimir_respuestas_completas) {
            //reducir el set de respuestas para mostrar solo las que fueron elegidas
            $respuestas = $this->quitar_no_elegidas($respuestas);
        }
        
        // Valores de formateo
        $indice_opcion	  = 1;
        $respuestas 	  = $this->reordenar_respuestas($respuestas);
        $ultima_respuesta = end($respuestas);

        // Salida pdf para los elementos tr y td 
        foreach($respuestas as $respuesta) {
            $seleccionada = (isset($respuesta['sel']) && $respuesta['sel'] == 'S');
            $imagen = $seleccionada ? $this->get_imagen_seleccionada() : $this->get_imagen();
            $incluir_colspan = $respuesta['respuesta'] == $ultima_respuesta['respuesta'];

            if ($indice_opcion == 1) {
                $tr_def  = '<tr style="line-height:10px;">';
                $colspan = $incluir_colspan ? 'colspan="3"' : '';
                $td_def	 = "<td $colspan>$imagen".$respuesta['respuesta_valor'].'</td>';
                $pdf    .= $tr_def.$td_def;
                $indice_opcion++;
                continue;
            }

            if ($indice_opcion == 2) {
                $colspan = $incluir_colspan ? 'colspan="2"' : '';
                $pdf    .= "<td $colspan>$imagen".$respuesta['respuesta_valor'].'</td>';
                $indice_opcion++;
                continue;
            }

            $pdf .= "<td>$imagen".$respuesta['respuesta_valor'].'</td></tr>';
            $indice_opcion = 1;
        }

        $pdf .= $indice_opcion != 1 ? '</tr>' : '';
        $pdf .= $this->get_post_pdf();
        return $pdf;
    }
    
    /*
     * En caso de que dentro de las opciones se encuentren respuestas tales como otro/s,
     * otra/s o No Responde y éstas no se encuentren al final las mueve hasta dicho lugar.
     */
    function reordenar_respuestas($respuestas)
    {
            foreach ($respuestas as $clave => $respuesta) {
                    $pasar_al_final = $this->contiene_valor_otro($respuesta['respuesta_valor']) || $this->contiene_valor_no_responde($respuesta['respuesta_valor']);

                    if ($pasar_al_final) {
                            $otro = $respuesta;
                            unset($respuestas[$clave]);
                            $respuestas[] = $otro;
                            break;
                    }
            }

            return $respuestas;
    }
    
    function quitar_no_elegidas($respuestas) 
    {
        $elegidas = array();
        foreach ($respuestas as $respuesta) {
            if (isset($respuesta['sel']) && $respuesta['sel'] == 'S') {
                $elegidas[] = $respuesta;
            }
        }
        return $elegidas;
    }
    
    function contiene_valor_otro($valor)
    {
        return (strncasecmp($valor, 'otro', 4) == 0) || (strncasecmp($valor, 'otra', 4) == 0);
    }

    function contiene_valor_no_responde($valor)
    {
        return (strcasecmp($valor, 'no responde') == 0);
    }
	
}
?>