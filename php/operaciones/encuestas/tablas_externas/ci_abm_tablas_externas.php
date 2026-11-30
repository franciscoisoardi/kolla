<?php
class ci_abm_tablas_externas extends toba_ci
{
    protected $s__tabla;
    protected $s__filtro;
            
    function get_tabla()
    {
        return $this->s__tabla['nombre'];
    }
    
    //------------------------------------------------------------------------------------
	//---- Eventos -----------------------------------------------------------------------
	//------------------------------------------------------------------------------------
    
    function evt__cancelar()
	{
        unset($this->s__tabla);
        
        $this->set_pantalla('pant_seleccion');
	}
    
    //-----------------------------------------------------------------------------------
	//---- filtro -----------------------------------------------------------------------
	//-----------------------------------------------------------------------------------

	function conf__filtro(toba_ei_filtro $filtro)
	{
        if (isset($this->s__filtro)) {
            $filtro->set_datos($this->s__filtro);
        }
	}

	function evt__filtro__filtrar($datos)
	{
        $this->s__filtro = $datos;
	}

	function evt__filtro__cancelar()
	{
        unset($this->s__filtro);
	}

	//-----------------------------------------------------------------------------------
	//---- cuadro -----------------------------------------------------------------------
	//-----------------------------------------------------------------------------------

	function conf__cuadro(toba_ei_cuadro $cuadro)
	{
        $tablas = toba::consulta_php('consultas_encuestas')->get_lista_tablas_esquema_kolla($this->dep('filtro')->get_sql_where());
        // Pego las ugs
        foreach ($tablas as $k => $tabla) {
            $ugs = rs_convertir_asociativo(toba::consulta_php('co_datos_externos')->get_unidades_gestion_presentes($tabla['nombre']), array('unidad_gestion_nombre'), 'unidad_gestion_nombre');
            $tablas[$k]['unidad_gestion'] = implode(', ', $ugs);
        }
        
        $cuadro->set_datos($tablas);
	}

	function evt__cuadro__seleccion($seleccion)
	{
        $this->s__tabla = $seleccion;
        $this->set_pantalla('pant_edicion');
	}

	//-----------------------------------------------------------------------------------
	//---- cuadro_ugs -------------------------------------------------------------------
	//-----------------------------------------------------------------------------------

	function conf__cuadro_ugs(toba_ei_cuadro $cuadro)
	{
        $cuadro->set_titulo('Unidades de Gestión para la tabla <strong>'.$this->get_tabla().'</strong>');
        $cuadro->set_datos(toba::consulta_php('co_datos_externos')->get_unidades_gestion_presentes($this->get_tabla()));
        $cuadro->set_eof_mensaje('La tabla no está vinculada a ninguna unidad de gestión.');
	}

	function evt__cuadro_ugs__desvincular($seleccion)
	{
        if (act_tablas_asociadas::es_utilizada_en_pregunta($this->get_tabla(), $seleccion['unidad_gestion'])) {
            throw new toba_error('La tabla está siendo utilizada en la definición de alguna pregunta en la unidad de gestión.');
        }
        
        abm::baja('sge_tabla_externa', ['tabla_externa_nombre' => $this->get_tabla(), 'unidad_gestion' => $seleccion['unidad_gestion']]);
        
        toba::notificacion()->agregar($this->get_mensaje('guardar_ok'), 'info');
	}

	function conf_evt__cuadro_ugs__desvincular(toba_evento_usuario $evento, $fila)
	{
	}

	//-----------------------------------------------------------------------------------
	//---- form_ua ----------------------------------------------------------------------
	//-----------------------------------------------------------------------------------

	function conf__form_ua(toba_ei_formulario $form)
	{
	}

	function evt__form_ua__vincular($datos)
	{
        if (!abm::existen_registros('sge_tabla_externa', ['tabla_externa_nombre' => $this->get_tabla(), 'unidad_gestion' => $datos['unidad_gestion']])) {
            abm::alta('sge_tabla_externa', ['tabla_externa_nombre' => $this->get_tabla(), 'unidad_gestion' => $datos['unidad_gestion']]);
        
            toba::notificacion()->agregar($this->get_mensaje('guardar_ok'), 'info');
        } else {
            toba::notificacion()->error('La unidad de gestión ya se encuentra vinculada.');
        }
	}

}
?>