<?php
class ci_comprobante_respuesta extends toba_ci
{
    protected $s__form;
    protected $s__comprobante;
    
    function get_comprobante()
    {
        $comprobante = new comprobante_config();
        
        return $comprobante->get();
    }
    
    function get_html_imagen($url)
    {
        return "<img src='$url' class='img-responsive' alt='Imagen del comprobante'>";
    }
    
    function get_path_comprobante($archivo=null)
    {
        $path = toba::proyecto()->get_path().'/www/img';
        
        if (isset($archivo)) {
            if ($archivo == 'logo_univ.jpg') {
                $path .= '/'.$archivo;
            } else {
                $path .= '/comprobantes/'.$archivo;
            }
        }
        
        return $path;
    }
    
	//-----------------------------------------------------------------------------------
	//---- Eventos ----------------------------------------------------------------------
	//-----------------------------------------------------------------------------------

	function evt__procesar()
	{
        $comprobante = new comprobante_config();

        $comprobante->cargar_desde_arreglo($this->s__form);
        
        $comprobante->guardar();
        
        toba::notificacion()->info('Configuración actualizada.');
        
        $this->evt__cancelar();
	}

	function evt__cancelar()
	{
        unset($this->s__form);
        unset($this->s__comprobante);
	}

	//-----------------------------------------------------------------------------------
	//---- form -------------------------------------------------------------------------
	//-----------------------------------------------------------------------------------

	function conf__form(toba_ei_formulario $form)
	{
        $form->set_modo_descripcion(false);
        $form->set_descripcion("Esta configuración afecta de manera transversal a todos los perfiles del sistema. Las habilitaciones que no utilicen un comprobante personalizado mostrarán un comprobante con las características definidas en esta operación.", 'warning');
        
        $datos = $this->get_comprobante();
            
        if ($datos['url_imagen']) {
            $form->ef('archivo_vista_previa')->set_estado($this->get_html_imagen($datos['url_imagen']['url']));
        }

        $form->set_datos($datos);
	}

	function evt__form__modificacion($datos)
	{
        $this->s__form = $datos;
        
        // Verifico si se ha seleccionado un logo
		if (isset($datos['archivo']) && $datos['archivo']['error'] == 0) {
            $extension = pathinfo($datos['archivo']['name'], PATHINFO_EXTENSION);
            
            $archivo = uniqid().'.'.$extension;
            
            if (!move_uploaded_file($datos['archivo']['tmp_name'], $this->get_path_comprobante($archivo))) {
                throw new toba_error('No se pudo subir la imagen.');
            }
            
            $this->s__form['path_imagen'] = $archivo;
        }
	}

}

?>