<?php
class ci_seleccion_enlances_habilitacion extends toba_ci
{
    protected $s__unidad_gestion;
    protected $s__habilitacion;
    protected $s__habilitacion_model;
    protected $s__filtro_concepto;
    
    function ini__operacion()
	{
		$habilitacion = toba::memoria()->get_parametro('habilitacion');
		$unidad_gestion = toba::memoria()->get_parametro('unidad_gestion');

		$this->s__habilitacion = current(toba::consulta_php('consultas_habilitaciones')->get_habilitacion($habilitacion, $unidad_gestion));
    }

	function get_habilitacion()
	{
		return $this->s__habilitacion['habilitacion'];
	}

	function get_ug()
	{
		return $this->s__habilitacion['unidad_gestion'];
	}

	//-----------------------------------------------------------------------------------
	//---- formulario_habilitacion ------------------------------------------------------
	//-----------------------------------------------------------------------------------

	function conf__formulario_habilitacion(toba_ei_formulario $form)
	{
		$form->ef('habilitacion')->set_estado($this->s__habilitacion['descripcion']);

	    if (isset($this->s__filtro_concepto)) {
	        $form->ef('grupo')->set_estado($this->s__filtro_concepto);
	    }
	}
	
	function agregar_conceptos_combo()
	{
	    return toba::consulta_php('consultas_habilitaciones')->get_conceptos_por_habilitacion($this->get_habilitacion(), $this->get_ug());
	}

	function evt__formulario_habilitacion__filtrar($datos)
	{
	    $this->s__filtro_concepto = !isset($datos['grupo']) ? 0 : $datos['grupo'];
	}

	function evt__formulario_habilitacion__cancelar()
	{
	    unset($this->s__filtro_concepto);
	}

	//-----------------------------------------------------------------------------------
	//---- cuadro -----------------------------------------------------------------------
	//-----------------------------------------------------------------------------------

	function conf__cuadro(toba_ei_cuadro $cuadro)
	{
	    if (isset($this->s__filtro_concepto)) {
	        $grupo = $this->s__filtro_concepto == 0 ? null : $this->s__filtro_concepto;

	        $datos = toba::consulta_php('consultas_habilitaciones')->get_lista_formularios_simplificado([
				'habilitacion' => $this->get_habilitacion(),
				'concepto' => $grupo
			]);

			$base_url = toba_http::get_protocolo().toba_http::get_nombre_servidor();

	        foreach ($datos as $clave => $data) :
	            $parametros = [
					'habilitacion' => $this->get_habilitacion(),
					'fh' => $data['formulario_habilitado']
				];

	            $url = $base_url.toba::vinculador()->get_url(null, '3464', $parametros);

	            $id = "link_{$data['formulario_habilitado']}";

	            $datos[$clave]['link'] = '<a href="'.$url.'" id ="'.$id.'"data-toggle="tooltip" data-placement="left" title="Copia el enlace para previsualizar" onclick="copyToClipboard(event, this);return false;" ><span class="glyphicon glyphicon-link"></span></a>';
			endforeach;

	        $cuadro->set_datos($datos);
	    }
	}

	function conf_evt__cuadro__seleccion(toba_evento_usuario $evento, $fila)
	{
	    $datos = $this->dep('cuadro')->get_datos();

	    if (isset($datos[$fila]['formulario_habilitado']) ) {
	        $evento->vinculo()->agregar_parametro('fh', $datos[$fila]['formulario_habilitado']);
	        $evento->vinculo()->agregar_parametro('habilitacion', $this->get_habilitacion());
	        
	        $evento->activar();
	    } else {
	        $evento->set_imagen('gentleface/black/invisible_revert_icon&16.png', 'proyecto');
	        $evento->desactivar();
	    }
	}

}
?>