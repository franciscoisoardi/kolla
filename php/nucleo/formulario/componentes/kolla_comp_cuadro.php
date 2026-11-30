<?php

abstract class kolla_comp_cuadro extends kolla_comp_encuesta
{

    function __construct($validador, $atributos, $clases)
    {
        parent::__construct($validador, $atributos, $clases);
    }

    abstract function get_pre($id);
    abstract function get_opcion($id, $idencabezado, $clave, $valor, $seleccionada, $pregunta);
    abstract function get_post($id);

    function get_html($metadatos)
    {
        $this->metadatos = $metadatos;

        $id_html = explode('_', $metadatos['id_html_componente']);

        $nombre = $this->get_pregunta_nombre();

        $html = "<label for='{$metadatos['id_html_componente']}' id='{$metadatos['id_html_label']}' class='mb-2 fw-semibold'>{$nombre}</label>";

        $html .=  $this->get_pre($metadatos['encuesta_definicion']);
        $html .= "<div class='table-responsive'>";
        $html .= "  <table id='{$metadatos['id_html_componente']}' class='table table-striped table-bordered table-light pregunta-cuadro' style='text-align: center'>
                        <thead>
                            <tr><th scope='col'>&nbsp;</th>";

        $primera = reset($metadatos['respuestas_cuadro']);

        if (!empty($primera['respuestas'])) {
            foreach ($primera['respuestas'] as $opcion) {
                $html .= "<th scope='col' style='text-align: center'>{$opcion['respuesta_valor']}</th>";
            }
        }

        $html .= "          </tr>
                        </thead>
                        <tbody>";

        // Filas del cuadro
        foreach ($metadatos['respuestas_cuadro'] as $respuestas) :
            $html .= "<tr>
                        <td scope='row' class='fw-semibold'>{$respuestas['pregunta_nombre']}</td>";

            foreach ($respuestas['respuestas'] as $respuesta) :
                $clave = $respuesta['respuesta'];
                $valor = $respuesta['respuesta_valor'];
                $seleccionada = isset($respuesta['sel']) && $respuesta['sel'] == 'S';

                $html .= $this->get_opcion(
                    $id_html[0] . '_' . $id_html[1] . '_' . $respuestas['encuesta_definicion'],
                    $metadatos['id_html_label'],
                    $clave,
                    $valor,
                    $seleccionada,
                    $respuesta['pregunta'] ?? null
                );
            endforeach;
            $html .= "</tr>";
        endforeach;

        $html .= "</tbody></table></div>" . $this->get_post($metadatos['id_html_componente']);

        return $html;
    }

    public function get_pre_pdf($completar_impreso = true)
    {
        return parent::get_pre_pdf($completar_impreso);
    }

    public function get_post_pdf()
    {
        return parent::get_post_pdf();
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
        $pdf .= "<table>";
        $pdf .= "<tr><th scope='col'></th>";

        foreach ($respuestas_cuadro[0]['respuestas'] as $opcion) {
            $pdf .= "<th scope='col' style='text-align: center'>" . $opcion['respuesta_valor'] . "</th>";
        }

        $pdf .= "</tr>";

        foreach ($respuestas_cuadro as $respuesta_cuadro) {
            $pdf .= "<tr><th scope='row'>" . $respuesta_cuadro['pregunta_nombre'] . "</th>";

            foreach ($respuesta_cuadro['respuestas'] as $respuesta) {
                $seleccionada = (isset($respuesta['sel']) && $respuesta['sel'] == 'S');
                $imagen = $seleccionada ? $this->get_imagen_seleccionada() : $this->get_imagen();
                $pdf .= "<td>$imagen</td>";
            }

            $pdf .= "</tr>";
        }

        $pdf .= '</table>';
        $pdf .= $this->get_post_pdf();
        return $pdf;
    }
}
