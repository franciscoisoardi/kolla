<?php
class ci_comprobantes extends ci_navegacion_por_ug
{
    protected $s__form;
    protected $s__imagen_borrar;
    
    function set_borrar_imagen($imagen)
    {
        $this->s__imagen_borrar = $imagen;
    }
    
    function get_borrar_imagen()
    {
        return $this->s__imagen_borrar;
    }
    
    /**
     * @return toba_datos_tabla
     */
    function comprobante()
    {
        return $this->dep('datos');
    }
            
    function get_listado()
    {
        $this->set_ug();
        
        return toba::consulta_php('consultas_formularios')->get_comprobantes($this->get_filtro('sge_comprobante'));
    }
    
    function get_etiquetas_cuadro()
    {
        return ['comprobantes'];
    }
    
    function conf__cuadro(toba_ei_cuadro $cuadro) 
    {
        $cuadro->evento('destacar')->set_alineacion_pre_columnas(true);
        
        parent::conf__cuadro($cuadro);
    }


    function conf_evt__cuadro__destacar(toba_evento_usuario $evento, $fila)
    {
        $datos = $this->dep('cuadro')->get_datos();
        
        if ($datos[$fila]['destacado']) {
            $evento->set_estilo_css('icono-destacado glyphicon-star');
            $evento->set_msg_ayuda('Quitar destacado');
        } else {
            $evento->set_estilo_css('icono-grisado-destacado glyphicon-star-empty');
            $evento->set_msg_ayuda('Destacar');
        }
    }
    
    function evt__cuadro__destacar($seleccion)
    {
        $this->comprobante()->cargar($seleccion);
        $res = $this->comprobante()->get();
        
        $this->comprobante()->set_columna_valor('destacado', $res['destacado'] ? false : true);
        
        $this->comprobante()->sincronizar();
        $this->comprobante()->resetear();
    }
    
	//-----------------------------------------------------------------------------------
	//---- form -------------------------------------------------------------------------
	//-----------------------------------------------------------------------------------

	function conf__form(toba_ei_formulario $form)
	{
        if (isset($this->s__form)) {
            $form->set_datos($this->s__form);
            unset($this->s__form);
        } elseif ($this->comprobante()->esta_cargada()) {
            $form->set_datos($this->comprobante()->get());
        }
        
        if ($this->comprobante()->esta_cargada()) {
            $archivo = $this->comprobante()->get_columna('path_imagen');
            
            if (isset($archivo)) {
                $www = toba::proyecto()->get_www('img/comprobantes/'.$archivo);
                
                $form->ef('archivo_vista_previa')->set_estado("<img src='{$www['url']}' class='img-responsive' alt='Imagen del comprobante'>");
                $form->ef('archivo')->set_estado('');
            } else {
                $form->desactivar_efs(['archivo_vista_previa']);
            }
        } else {
            $form->ef('archivo')->set_obligatorio();
            $form->desactivar_efs(['archivo_vista_previa']);
        }
	}

	function evt__form__modificacion($datos)
	{
        if (!$this->comprobante()->esta_cargada()) {
            $datos['unidad_gestion'] = $this->s__ug;
        }
        
        $this->s__form = $datos;
        $this->comprobante()->set($datos);
        
        // Verifico si se ha seleccionado un logo
		if (isset($datos['archivo']) && $datos['archivo']['error'] == 0) {
            $extension = pathinfo($datos['archivo']['name'], PATHINFO_EXTENSION);
            
            $archivo = uniqid().'.'.$extension;
            
            if (!move_uploaded_file($datos['archivo']['tmp_name'], $this->get_path_comprobantes().'/'.$archivo)) {
                throw new toba_error('No se pudo subir la imagen.');
            }
            
            // Analizo si tenía una imagen previamente guardada
            if ($imagen = $this->comprobante()->get_columna('path_imagen')) {
                $this->set_borrar_imagen($imagen);
            }
            
            $this->comprobante()->set_columna_valor('path_imagen', $archivo);
        }
	}
    
    function cancelar() 
    {
        $this->eliminar_archivos();
        unset($this->s__form);
        parent::cancelar();
    }
    
    function get_path_comprobantes()
    {
        return toba::proyecto()->get_path().'/www/img/comprobantes';
    }
    
    /**
     * Elimina archivos que ya no se utilizan
     */
    function eliminar_archivos()
    {
        $imagen = $this->get_path_comprobantes().'/'.$this->get_borrar_imagen();
        
        if (file_exists($imagen) && is_file($imagen) && !is_link($imagen)) {
            unlink($imagen);
        }
    }

	//-----------------------------------------------------------------------------------
	//---- Configuraciones --------------------------------------------------------------
	//-----------------------------------------------------------------------------------

	function conf__edicion(toba_ei_pantalla $pantalla)
	{
        if (!$this->comprobante()->esta_cargada()) {
            $pantalla->eliminar_evento('eliminar');
        }
	}
    
}
?>