<?php

class pregunta_dependencia_def 
{
    private $_definicion;
    private $_componente;

    function __construct($definicion, $componente)
    {
        $this->_componente = $componente;
        $this->_definicion = $definicion;
    }
    
    function get_respuesta()
    {
        return $this->_definicion[0]['valor'];
    }

    function get_respuestas_totales()
    {
        return $this->_definicion;
    }
    
    function get_definicion_js()
    {
        $this->_agrupar_definiciones();
        $pregunta = $this->get_pregunta();
        $js = '';
        
        foreach ($this->_definicion as $clave => $definicion) {
            $clave = explode('+', $clave);
 
            list($condicion, $respuesta) = $clave;
            $extra = null;
            
            if (in_array($this->_componente, array('list', 'texto_fecha', 'fecha_calculo_anios', 'texto_numeroentero', 'texto_numerodecimal', 'texto_numeroedad', 'texto_numeroanio'))) {
                $extra = $respuesta;
            }
            $js .= "var clave = '#'.concat(this.id);\n";
            $js .= "var error = $(clave).parents('.form-group').hasClass('has-error');\n";
            $js .= "if (error) {return;}\n";
            $js .= $pregunta->get_condicion($condicion)->get_js_extra($extra);
            $js .= "if (".$pregunta->get_condicion($condicion)->get_js('valor', $respuesta).") {\n";
            $js .= $this->_get_accion_js($definicion);
            $js .= "}\n";
        }
        
        return $js;
    }
    
    function get_definicion_js_check($value)
    {
        $pregunta = $this->get_pregunta();
        $js = '';
        $condicion = $value['condicion'];
        $respuesta = $value['valor'];

        $js .= "var str = (this.id).match(/c[0-9]+/);
                (str != null) ? idelto = str[0].substring(1, str[0].length) : idelto = '';\n";
        $js .= "var seleccionados = buscar_elementos_checkbox_seleccionados(id, idelto); \n";
        $js .= $pregunta->get_condicion($condicion)->get_js_extra($respuesta);
        $js .= "if (" . $pregunta->get_condicion($condicion)->get_js("", "") . ") {\n";
        $js .= $this->_get_accion_js_check($value);
        $js .= "}\n";

        return $js;
    }
    
    /*
     * Se generan las acciones para cada una de las dependencias.
     * En particular, si son de estilo cuadro se generarán para cada una de las filas del mismo
     */
    private function _get_accion_js($dependencias)
    {
        $accion_then = [];
        $accion_else = [];
        
        foreach ($dependencias as $clave => $definicion) {
            
            if (in_array($definicion['componente_definicion'], ['cuadro_simple', 'cuadro_multiple']) && in_array($definicion['accion'], ['habilitar','deshabilitar'])) {
                $preguntas_fila = toba::consulta_php('co_preguntas')->get_preguntas_fila_cuadro($definicion['pregunta_accion']);
                
                if (in_array($definicion['componente_definicion'], ['cuadro_simple','cuadro_multiple'])) {
                    switch ($definicion['accion']) {
                        case 'habilitar':
                            $accion_then = array_merge($accion_then, array("cambiar_estilo_cuadro_habilitado(this, {$definicion['encuesta_definicion_accion']}, idelto);"));
                            $accion_else = array_merge($accion_else, array("cambiar_estilo_cuadro_deshabilitado(this, {$definicion['encuesta_definicion_accion']}, idelto);"));
                            break;
                        case 'deshabilitar':
                            $accion_then = array_merge($accion_then, array("cambiar_estilo_cuadro_deshabilitado(this, {$definicion['encuesta_definicion_accion']}, idelto);"));
                            $accion_else = array_merge($accion_else, array("cambiar_estilo_cuadro_habilitado(this, {$definicion['encuesta_definicion_accion']}, idelto);"));
                            break;
                    }
                }
                
                $datos_enc_def_accion = catalogo::consultar('consultas_encuestas', 'get_pregunta_encuesta_definicion', [$definicion['encuesta_definicion_accion']]);
                
                foreach ($preguntas_fila as $pregunta_fila) {
                    
                    $datos = toba::consulta_php('co_preguntas_dependientes')->get_datos_encuesta_definicion_pregunta($definicion['encuesta'], $datos_enc_def_accion['bloque'], $pregunta_fila['pregunta_fila']);
                    
                    $definicion['encuesta_definicion_accion'] = $datos['encuesta_definicion'];
                    $definicion['pregunta_accion'] = $pregunta_fila['pregunta_fila'];
                    $definicion['componente'] = $datos['componente'];
                    
                    $accion_then = array_merge($accion_then, $this->get_accion_then($definicion));
                    $accion_else = array_merge($accion_else, $this->get_accion_else($definicion));
                }
            } else {
                $accion_then = array_merge($accion_then, $this->get_accion_then($definicion));
                $accion_else = array_merge($accion_else, $this->get_accion_else($definicion));
            }
        }
        
        if (!empty($accion_then) && !empty($accion_else)) {
            $js = implode("\n", $accion_then)."\n";
            $js .= "} else {\n";
            $js .= implode("\n", $accion_else)."\n";
            return $js;
        } else {
            return '';
        }
    }
    
    private function get_accion_then($definicion)
    {
        switch ($definicion['accion']) {
            case 'habilitar':
                return $this->_get_acciones_then_habilitar($definicion);
            case 'deshabilitar':
                return $this->_get_acciones_else_habilitar($definicion);
            case 'mostrar':
                return $this->_get_acciones_then_mostrar($definicion);
            case 'ocultar':
                return $this->_get_acciones_else_mostrar($definicion);
        }
    }
    
    private function get_accion_else($definicion)
    {
        switch ($definicion['accion']) {
            case 'habilitar':
                return $this->_get_acciones_else_habilitar($definicion);
            case 'deshabilitar':
                return $this->_get_acciones_then_habilitar($definicion);
            case 'mostrar':
                return $this->_get_acciones_else_mostrar($definicion);
            case 'ocultar':
                return $this->_get_acciones_then_mostrar($definicion);
        }
    }

    private function _get_accion_js_check($dependencias)
    {
        $accion_then = $this->get_accion_then($dependencias);
        $accion_else = $this->get_accion_else($dependencias);

        if (!empty($accion_then) && !empty($accion_else)) {
            $js = implode("\n", $accion_then)."\n";
            $js .= "} else {\n";
            $js .= implode("\n", $accion_else)."\n";
            return $js;
        } else {
            return '';
        }
    }
    
    private function _get_acciones_then_habilitar($definicion)
    {
        $acciones = [];
        $definicion = isset($definicion[0]) ? $definicion[0] : $definicion;
        
        if ($definicion['pregunta_accion']) {
            switch ($definicion['componente_definicion']) :
                case 'localidad':
                case 'localidad_y_cp':
                    $acciones[] = "habilitar_elemento_localidad(this, {$definicion['encuesta_definicion_accion']});";
                    break;
                case 'radio':
                    $acciones[] = "habilitar_elemento_radio(this, {$definicion['encuesta_definicion_accion']}, idelto);";
                    break;
                case 'check':
                    $acciones[] = "habilitar_elemento_checkbox(this, {$definicion['encuesta_definicion_accion']}, idelto);";
                    break;
                default:
                    $acciones[] = "habilitar_elemento(this, {$definicion['encuesta_definicion_accion']});";
                    break;
            endswitch;

            if ($definicion['obligatoria']) {
                $acciones[] = "hacer_obligatoria(this, {$definicion['encuesta_definicion_accion']}, idelto);";
            }
        } else {
            //$acciones[] = "habilitar_bloque(this, {$definicion['bloque_accion']});";
        }
        
        return $acciones;
    }
    
    private function _get_acciones_else_habilitar($definicion)
    {
        $acciones = [];
        $definicion = isset($definicion[0]) ? $definicion[0] : $definicion;

        if ($definicion['pregunta_accion']) {
            switch ($definicion['componente_definicion']) :
                case 'localidad':
                case 'localidad_y_cp':
                    $acciones[] = "deshabilitar_elemento_localidad(this, {$definicion['encuesta_definicion_accion']});";
                    break;
                case 'radio':
                    $acciones[] = "deshabilitar_elemento_radio(this, {$definicion['encuesta_definicion_accion']}, idelto);";
                    break;
                case 'check':
                    $acciones[] = "deshabilitar_elemento_checkbox(this, {$definicion['encuesta_definicion_accion']}, idelto);";
                    break;
                default:
                    $acciones[] = "deshabilitar_elemento(this, {$definicion['encuesta_definicion_accion']});";
                    break;
            endswitch;

            if ($definicion['obligatoria']) {
                $acciones[] = "sacar_obligatoria(this, {$definicion['encuesta_definicion_accion']}, idelto);";
            }
        } else {
            //$acciones[] = "deshabilitar_bloque(this, {$definicion['bloque_accion']});";
        }
        
        return $acciones;
    }
    
    private function _get_acciones_else_mostrar($definicion)
    {   
        $acciones = array();
        $definicion = isset($definicion[0]) ? $definicion[0] : $definicion;
        if ($definicion['pregunta_accion']) {
            if ($definicion['componente_definicion'] != 'label' && $definicion['componente_definicion'] != 'etiqueta_titulo' && $definicion['componente_definicion'] != 'etiqueta_texto_enriquecido') {
                $anexo = ($definicion['componente_definicion'] == 'radio') ? '_radio' : '';
                
                if (in_array($definicion['componente_definicion'], ['cuadro_simple', 'cuadro_multiple'])) {
                    $acciones[] = "eliminar_selecciones_cuadro(this, {$definicion['encuesta_definicion_accion']}, idelto);";
                }
                
                $acciones[] = "colapsar_elemento$anexo(this, {$definicion['encuesta_definicion_accion']}, idelto);";
            } else {
                $acciones[] = "colapsar_etiqueta(this, {$definicion['encuesta_definicion_accion']});";
            }

            if ($definicion['obligatoria']) {
                $acciones[] = "sacar_obligatoria(this, {$definicion['encuesta_definicion_accion']}, idelto);";
            }
        } else {
            $acciones[] = "slideup_bloque(this, {$definicion['bloque_accion']});";
        }
        
        return $acciones;
    }
    
    private function _get_acciones_then_mostrar($definicion)
    {
        $acciones = array();
        $definicion = isset($definicion[0]) ? $definicion[0] : $definicion;
        
        if ($definicion['pregunta_accion']) {
            if ($definicion['componente_definicion'] != 'label'  && $definicion['componente_definicion'] != 'etiqueta_titulo' && $definicion['componente_definicion'] != 'etiqueta_texto_enriquecido') {
                $anexo = ($definicion['componente_definicion'] == 'radio')?'_radio':'';
                $acciones[] = "descolapsar_elemento$anexo(this, {$definicion['encuesta_definicion_accion']}, idelto);";
             } else {
                $acciones[] = "descolapsar_etiqueta(this, {$definicion['encuesta_definicion_accion']});";
            }   
            if ($definicion['obligatoria']) {
                $acciones[] = "hacer_obligatoria(this, {$definicion['encuesta_definicion_accion']}, idelto);";
            }
        } else {
            $acciones[] = "slidedown_bloque(this, {$definicion['bloque_accion']});";
        }
        
        return $acciones;
    }
    
    private function _agrupar_definiciones()
    {
        $defs = array();

        foreach ($this->_definicion as $definicion) {
            $definicion = isset($definicion[0]) ? $definicion[0] : $definicion;
            $clave = $definicion['condicion'].'+'.$definicion['valor'];
            
            if (isset($defs[$clave])) {
                $defs[$clave][] = $definicion;
            } else {
                $defs[$clave] = array($definicion);
            }
        }
        
        $this->_definicion = $defs;
    }
    
    function get_componente()
    {
        return $this->_componente;
    }
    
    function get_pregunta()
    {
        return kolla::co('co_preguntas_dependientes')->get_pregunta($this->get_componente());
    }
    
}
