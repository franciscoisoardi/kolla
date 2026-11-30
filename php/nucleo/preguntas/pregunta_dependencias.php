<?php

class pregunta_dependencias
{
    private $_dependencias; // Preguntas disparadoras sge_pregunta_dependencia_definicion
    
    function __construct($dependencias)
    {
        $this->_dependencias = $dependencias;
    }
    
    function get_dependencias_js()
    {
        if (!empty($this->_dependencias)) {
            $js = "<script>\n";
            $js .= "$(document).ready(function(){\n";
            foreach ($this->_dependencias as $dependencia) {

                // Cabecera de la función
                $componente = $dependencia['componente'];
                
                // Definición de valores y acciones que se disparan por las dependencias
                $definicion = new pregunta_dependencia_def($dependencia['definicion'], $componente);

                if ($componente == 'check' || $componente == 'cuadro_multiple') {
                    
                    $dependencias_check = $definicion->get_respuestas_totales();

                    foreach ($dependencias_check as $key => $reglas) {
                        $respuestas = explode(',', $reglas['valor']);

                        foreach ($respuestas as $key => $value) {
                            // Cuerpo de la función
                            $id  = $dependencia['encuesta_definicion'].'.'.$value;
                            $js .= "get_preguntas('{$id}').on('change', function() {\n";
                            $js .= "var id = '{$dependencia['encuesta_definicion']}'; \n";
                            $js .= $definicion->get_definicion_js_check($reglas);
                            // Fin de la función
                            $js .= "}).change();\n";
                        }
                    }
                } else {
                    if ($componente == 'radio' || $componente == 'cuadro_simple') {
                        $metodo = 'get_preguntas_radio';
                    } elseif ($componente == 'localidad') {
                        $metodo = 'get_preguntas_localidad';
                    } else {
                        $metodo = 'get_preguntas';
                    }

                    // Cuerpo de la función
                    $id  = $dependencia['encuesta_definicion'];
                    $js .= "$metodo({$id}).on('change', function() {\n";
                    $js .= "var str = (this.id).match(/c[0-9]+/);
                            (str != null) ? idelto = str[0].substring(1, str[0].length) : idelto = '';
                            ";
                    if ($componente == 'radio') {
                        $js .= " var idradio = $id;\n";
                    }
                    $js .= $definicion->get_definicion_js();

                    // Fin de la función
                    $js .= "});
                            var radios = {$metodo}({$id});
                            var radioSeleccionado = radios.filter(':checked');

                            if (radioSeleccionado.length > 0) {
                                radioSeleccionado.first().trigger('change');
                            } else if (radios.length > 0) {
                                radios.first().trigger('change');
                            }
                            ";
                }
            }
            $js .= "});\n";
            $js .= "</script>\n";
            return $js;
        } else {
            return null;
        }
    }
        
    
}
