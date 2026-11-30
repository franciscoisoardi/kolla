<?php

class ci_edi_conceptos extends toba_ci
{
    protected $s__datos_concepto;
    
    function get_seleccion()
    {
        return $this->controlador()->get_seleccion();
    }
    
    function get_ug()
    {
        return $this->controlador()->get_ug();
    }
    
    function get_datos_concepto()
    {
        return $this->controlador()->dep('datos')->tabla('dt_concepto')->get();
    }
    
    function set_datos_concepto($datos)
    {
        $this->controlador()->dep('datos')->tabla('dt_concepto')->set($datos);
    }
    
    function get_filas_elementos()
    {
        return $this->controlador()->dep('datos')->tabla('dt_elemento')->get_filas();
    }
    
    function procesar_filas_elementos($filas)
    {
        $this->controlador()->dep('datos')->tabla('dt_elemento')->procesar_filas($filas);
    }
    
    function unset_concepto()
    {
        unset($this->s__datos_concepto);
    }
    
    //-----------------------------------------------------------------------------------
    //---- PANTALLA CONCEPTO ------------------------------------------------------------
    //-----------------------------------------------------------------------------------

    //---- concepto ---------------------------------------------------------------------

    function conf__concepto(toba_ei_formulario $form)
    {
        $seleccion = $this->get_seleccion();
        
        if (isset($seleccion)) {
            $datos = $this->get_datos_concepto();
            if (!isset($datos['sistema']) || !isset($datos['concepto_externo'])) {
                $form->desactivar_efs(array('sistema_nombre', 'concepto_externo'));
            } else {
                $filtro = array();
                $filtro['sistema'] = $datos['sistema'];
                $datos_sist = current(toba::consulta_php('consultas_encuestas_externas')->get_sistemas_externos($filtro));
                $datos['sistema_nombre'] = $datos_sist['nombre'];
                $form->set_solo_lectura();
                $this->pantalla()->eliminar_evento('eliminar');
                $this->pantalla()->eliminar_evento('guardar');
            }
            $datos['unidad_gestion'] = $this->get_ug();
            $form->set_datos($datos);
        } else {
            $form->desactivar_efs(array('sistema_nombre', 'concepto_externo'));

            if (isset($this->s__datos_concepto)) {
                $form->set_datos($this->s__datos_concepto);
            } else {
                $datos['unidad_gestion'] = $this->get_ug();
                $form->set_datos($datos);
            }
        }
    }

    function evt__concepto__modificacion($datos)
    {
        $this->s__datos_concepto = $datos;
        $this->set_datos_concepto($datos);
    }

    //---- elementos --------------------------------------------------------------------

    function conf__elementos(toba_ei_formulario_ml $form_ml)
    {
        $concepto = $this->get_datos_concepto();

        if (isset($concepto['sistema']) || isset($concepto['concepto_externo'])) {
            $form_ml->set_solo_lectura();
            $form_ml->desactivar_agregado_filas();
            $form_ml->desactivar_ordenamiento_filas();
        }

        $form_ml->set_datos($this->get_filas_elementos());
    }

    function evt__elementos__modificacion($datos)
    {
        $this->procesar_filas_elementos($datos);
    }
    
    //-----------------------------------------------------------------------------------
    //---- PANTALLA AGREGAR -------------------------------------------------------------
    //-----------------------------------------------------------------------------------
    
    function conf__pant_agregar(toba_ei_pantalla $pantalla)
    {
        $this->controlador()->eliminar_eventos();
    }
    
    //---- form_elemento ----------------------------------------------------------------

    function evt__form_elemento__agregar($datos)
    {
        if (!isset($datos['descripcion'])) {
            throw new toba_error('Debe completar la Descripción del elemento.');
        }
        
        try {
            act_elementos::insert_elemento($datos['descripcion'], $datos['url_img'], $this->get_ug());
            toba::notificacion()->agregar('El elemento se guardó correctamente.', 'info');
        } catch (toba_error $e) {
            throw new toba_error($e->getMessage());
        }
    }
    
    //---- form_tipo_elemento -----------------------------------------------------------
    
    function evt__form_tipo_elemento__agregar($datos)
    {
        if (!isset($datos['descripcion'])) {
            throw new toba_error('Debe completar la Descripción del tipo de elemento.');
        }
        
        try {
            act_tipo_elementos::insert_tipo_elemento($datos['descripcion'], $this->get_ug());
            toba::notificacion()->agregar('El tipo de elemento se guardó correctamente.', 'info');
        } catch (toba_error $e) {
            throw new toba_error($e->getMessage());
        }
    }
    
    //-----------------------------------------------------------------------------------
    //---- Funciones para los combos ----------------------------------------------------
    //-----------------------------------------------------------------------------------
    
    function get_combo_elementos($id = null)
    {
        $where = 'unidad_gestion = '.kolla_db::quote($this->get_ug());
        return toba::consulta_php('consultas_formularios')->get_combo_editable_elementos($id, $where);
    }
    
    function get_combo_tipos_elemento($id = null)
    {
        $where = 'unidad_gestion = '.kolla_db::quote($this->get_ug());
        return toba::consulta_php('consultas_formularios')->get_combo_editable_tipos_elemento($id, $where);
    }
	
}
?>