<?php

class ci_abm_conceptos extends ci_navegacion_por_ug
{
    function get_seleccion()
    {
        return $this->s__seleccion;
    }
    
    function get_ug()
    {
        return $this->s__ug;
    }
    
    function eliminar_eventos()
    {
        if ($this->pantalla()->existe_evento('eliminar')) {
            $this->pantalla()->eliminar_evento('eliminar');
        }
        
        if ($this->pantalla()->existe_evento('guardar')) {
            $this->pantalla()->eliminar_evento('guardar');
        }
    }
    
    //-----------------------------------------------------------------------------------
    //---- PANTALLA SELECCION -----------------------------------------------------------
    //-----------------------------------------------------------------------------------

    //---- cuadro -----------------------------------------------------------------------

    function get_listado()
    {
        $this->set_ug();
        return toba::consulta_php('consultas_encuestas_externas')->get_conceptos($this->get_filtro('sge_concepto'));
    }

    function get_etiquetas_cuadro()
    {
        return array('conceptos');
    }

    //-----------------------------------------------------------------------------------
    //---- PANTALLA EDICION -------------------------------------------------------------
    //-----------------------------------------------------------------------------------

    function conf__edicion(toba_ei_pantalla $pantalla)
    {
        if (!$this->dep('datos')->esta_cargada()) {
            $pantalla->eliminar_evento('eliminar');
        }
    }
    
    //-----------------------------------------------------------------------------------
    //---- Eventos ----------------------------------------------------------------------
    //-----------------------------------------------------------------------------------

    function evt__eliminar()
    {
        $this->validar_concepto();
        parent::evt__eliminar();
    }
    
    function evt__cancelar()
    {
        $this->dep('editor')->unset_concepto();
        parent::evt__cancelar();
    }
    
    function evt__guardar()
    {
        $elementos = $this->dep('datos')->tabla('dt_elemento')->get_filas();
        
        //Validaciones de los elementos asociados
        $this->validar_existencia($elementos);
        $this->validar_duplicados($elementos);
        
        parent::evt__guardar();
    }
    
    //-----------------------------------------------------------------------------------
    //---- Auxiliares -------------------------------------------------------------------
    //-----------------------------------------------------------------------------------
    
    function validar_concepto()
    {
        $seleccion = $this->get_seleccion();
        
        if (!isset($seleccion)) {
            return;
        }
        
        $concepto = $this->dep('datos')->tabla('dt_concepto')->get_columna('concepto');
        $cantidad = toba::consulta_php('consultas_formularios')->get_cantidad_formularios_habilitados_por_concepto($concepto);
        
        if ($cantidad > 0) {
            throw new toba_error('No se puede eliminar el concepto ya que está siendo utilizado por una habilitación.');
        }
    }
    
    function validar_existencia($datos)
    {
        if (empty($datos)) {
            throw new toba_error('Debe ingresar al menos un Elemento asociado.');
        }
    }
    
    function validar_duplicados($datos)
    {
        $elementos = array();
        foreach ($datos as $clave => $valor) {
            $clave = $valor['elemento'].$valor['tipo_elemento'];
            if (in_array($clave, $elementos)) {
                throw new toba_error_validacion('Se intenta ingresar un registro Elemento-Tipo que ya existe. Verifique las asociaciones.');
            } else {
                $elementos[] = $clave;
            }
        }
    }
    
}
?>