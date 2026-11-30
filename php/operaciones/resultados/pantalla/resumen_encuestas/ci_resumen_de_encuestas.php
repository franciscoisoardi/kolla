<?php
class ci_resumen_de_encuestas extends ci_navegacion_por_ug
{
    protected $s__filtro;
    protected $s__seleccion;
    protected $s__concepto;
    
    //-----------------------------------------------------------------------------------
    //---- PANTALLA SELECCION -----------------------------------------------------------
    //-----------------------------------------------------------------------------------
    
    //-----------------------------------------------------------------------------------
    //---- filtro -----------------------------------------------------------------------
    //-----------------------------------------------------------------------------------

    function conf__filtro(toba_ei_filtro $filtro)
    {
        $filtro->columna('fecha_desde')->set_condicion_fija('desde');
        $filtro->columna('fecha_hasta')->set_condicion_fija('hasta');
        parent::conf__filtro($filtro);
    }
    
    //-----------------------------------------------------------------------------------
    //---- cuadro_habilitaciones --------------------------------------------------------
    //-----------------------------------------------------------------------------------

    function conf__cuadro_habilitaciones(toba_ei_cuadro $cuadro)
    {
        $this->set_ug();
        $resultados = toba::consulta_php('consultas_habilitaciones')->get_habilitaciones_where($this->get_filtro('sge_habilitacion'));
        
        foreach ($resultados as $clave => $valor) {
            $resultados[$clave]['respuestas'] = toba::consulta_php('consultas_habilitaciones')->get_respuestas_registradas_habilitacion($valor['habilitacion']);
        }
        
        $cuadro->set_datos($resultados);
    }

    function evt__cuadro_habilitaciones__resumen($seleccion)
    {
        $this->s__seleccion = $seleccion['habilitacion'];
	$this->set_pantalla('resumen');
    }

    function evt__cuadro_habilitaciones__detalle($seleccion)
    {
        $this->s__seleccion = $seleccion['habilitacion'];
	$this->set_pantalla('detalle');
    }

    function conf_evt__cuadro_habilitaciones__detalle(toba_evento_usuario $evento, $fila)
    {
        //El informe de detalles solo se ofrece en habilitaciones nominales, internas y no públicas
        $datos = $this->dep('cuadro_habilitaciones')->get_datos();

        if ($datos[$fila]['anonima'] == 'N' && $datos[$fila]['externa'] == 'N' && $datos[$fila]['publica'] == 'N') {
            $evento->activar();
        } else {
            $evento->desactivar();
        }
    }
    
    //-----------------------------------------------------------------------------------
    //---- PANTALLA RESUMEN -------------------------------------------------------------
    //-----------------------------------------------------------------------------------
    
    //-----------------------------------------------------------------------------------
    //---- form_resumen -----------------------------------------------------------------
    //-----------------------------------------------------------------------------------
    
    function conf__form_resumen(toba_ei_formulario $form)
    {
        $datos_hab = toba::consulta_php('consultas_habilitaciones')->get_habilitacion($this->s__seleccion);
        
        if ($datos_hab[0]['publica'] == 'S') {
            $form->ef('concepto')->set_etiqueta('Concepto');
        }
        
        $datos = [
                    'habilitacion' => $datos_hab[0]['descripcion'],
                    'concepto' => $this->s__concepto
                ];

        $form->set_datos($datos);
        $form->ef('habilitacion')->set_solo_lectura();
    }
    
    function evt__form_resumen__modificacion($datos)
    {
        $this->s__concepto = $datos['concepto'];
    }

    function evt__form_resumen__recargar($datos)
    {
        $this->evt__form_resumen__modificacion($datos);
    }
    
    //-----------------------------------------------------------------------------------
    //---- cuadro resultados ------------------------------------------------------------
    //-----------------------------------------------------------------------------------

    function conf__resultados(toba_ei_cuadro $cuadro)
    {
        $filtro = [];
        $filtro['habilitacion'] = $this->s__seleccion;
        $datos_hab = toba::consulta_php('consultas_habilitaciones')->get_habilitacion($this->s__seleccion);
        
        if ($datos_hab[0]['publica'] == 'S') {
            $cuadro->eliminar_columnas(array('habilitados', 'sin_respuesta', 'grupo_concepto_descripcion'));
        } else {
            $cuadro->eliminar_columnas(array('formulario_concepto_descripcion'));
        }
        
        $publica_o_anonima = $datos_hab[0]['publica'] == 'S' || $datos_hab[0]['anonima'] == 'S';
        $interna_y_nominal = $datos_hab[0]['externa'] == 'N' && $datos_hab[0]['anonima'] == 'N' && $datos_hab[0]['permite_respuesta_parcial'] == 'N';

        if ($publica_o_anonima || $interna_y_nominal) {
            $cuadro->eliminar_columnas(array('incompletas'));
        }
        
        if (isset($this->s__concepto)) {
            $filtro['formulario_habilitado'] = $this->s__concepto;
        }
        
        $resultados = toba::consulta_php('consultas_reportes')->resumen_encuesta($filtro);
        $cuadro->set_datos($resultados);
    }
    
    //-----------------------------------------------------------------------------------
    //---- PANTALLA DETALLE -------------------------------------------------------------
    //-----------------------------------------------------------------------------------
    
    //-----------------------------------------------------------------------------------
    //---- form_detalle -----------------------------------------------------------------
    //-----------------------------------------------------------------------------------
    
    function conf__form_detalle(toba_ei_formulario $form)
    {
        $datos_hab = toba::consulta_php('consultas_habilitaciones')->get_habilitacion($this->s__seleccion);
        
        $datos = [
                    'habilitacion' => $datos_hab[0]['descripcion'],
                    'concepto' => $this->s__concepto
                ];

        $form->set_datos($datos);
        $form->ef('habilitacion')->set_solo_lectura();
    }
    
    function evt__form_detalle__modificacion($datos)
    {
        $this->s__concepto = $datos['concepto'];
    }

    function evt__form_detalle__recargar($datos)
    {
        $this->evt__form_detalle__modificacion($datos);
    }
    
    //-----------------------------------------------------------------------------------
    //---- cuadro_detalle ---------------------------------------------------------------
    //-----------------------------------------------------------------------------------

    function conf__cuadro_detalle(toba_ei_cuadro $cuadro)
    {
        $filtro = [];
        $filtro['habilitacion'] = $this->s__seleccion;
        
        if (isset($this->s__concepto)) {
            $filtro['formulario_habilitado'] = $this->s__concepto;
        }
        
        $resultados = toba::consulta_php('consultas_reportes')->informe_detallado_encuesta($filtro);
        $cuadro->set_datos($resultados);
    }
    
    //------------------------------------------------------------------------------------
    //---- Eventos -----------------------------------------------------------------------
    //------------------------------------------------------------------------------------
    
    function cancelar()
    {
        unset($this->s__seleccion);
        unset($this->s__concepto);
        $this->set_pantalla('seleccion');
    }
    
    //------------------------------------------------------------------------------------
    //---- Auxiliares --------------------------------------------------------------------
    //------------------------------------------------------------------------------------
    
    function get_grupos_conceptos_por_habilitacion()
    {
        $datos_hab = toba::consulta_php('consultas_habilitaciones')->get_habilitacion($this->s__seleccion);
        
        if ($datos_hab[0]['publica'] == 'S') {
            return toba::consulta_php('consultas_habilitaciones')->get_conceptos_por_habilitacion($this->s__seleccion, $this->s__ug);
        } else {
            return toba::consulta_php('consultas_habilitaciones')->get_grupos_conceptos_por_habilitacion($this->s__seleccion, $this->s__ug);
        }
    }
    
}
?>