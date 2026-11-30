<?php

class ci_exportar_o_importar_encuestas extends ci_navegacion
{
    protected $ejecucion_ok;
    protected $s__datos;
    protected $s__archivo;
    
    function get_encuesta()
    {
        return $this->s__datos['encuesta'];
    }
    
    //---- formulario -------------------------------------------------------------------
	
	function evt__formulario__modificacion($datos)
	{
        $this->s__datos = $datos;
        
        if ($datos['accion'] == 'E') {
            $this->accion_exportar_json();
        } else {
            $this->accion_importar_json();
        }
        
        $this->set_pantalla('pant_resultados');
	}

    function accion_importar_json()
    {
        $datos = $this->s__datos;

        if (isset($datos['archivo']) && $datos['archivo']['error'] == 0) {
            $archivo = $this->get_path_json();
            
            if (!move_uploaded_file($datos['archivo']['tmp_name'], $archivo)) {
                throw new toba_error('No se pudo subir el archivo.');
            }

            $migrador = new encuesta_migrador();
            $migrador->importar($archivo, $datos['unidad_gestion']);

            $this->ejecucion_ok = true;
        } else {
            $this->ejecucion_ok = false;
        }
    }

    function get_path_json()
    {
        return toba::proyecto()->get_path_temp().'/'.uniqid('encuesta_').'.json';
    }

    function accion_exportar_json()
    {
        $archivo = toba::proyecto()->get_path_temp().'/'.uniqid('encuesta_').'.json';

        $migrador = new encuesta_migrador($this->get_encuesta());

        $json = $migrador->exportar();

        file_put_contents($archivo, $json);

        $this->s__archivo = $archivo;

        $this->ejecucion_ok = true;
    }
    
    //-----------------------------------------------------------------------------------
	//---- PANTALLA RESULTADOS ----------------------------------------------------------
	//-----------------------------------------------------------------------------------
    
    //---- Configuraciones --------------------------------------------------------------
	
	function conf__pant_resultados(toba_ei_pantalla $pantalla)
	{
        if ($this->s__datos['accion'] == 'I') {
            $pantalla->eliminar_evento('descargar');
        }
        
        if ($this->ejecucion_ok) {
            $pantalla->set_descripcion('La operación se realizó correctamente.');
        } else {
            $pantalla->set_descripcion('Ocurrió un error. Revise el log.', 'error');
            $pantalla->eliminar_evento('descargar');
        }                     
	}
    
    function servicio__descargar()
    {
        $path_archivo = $this->s__archivo;
		
		if (file_exists($path_archivo)) {

            toba_http::headers_download('text/plain', basename($path_archivo), filesize($path_archivo));

			readfile($path_archivo);
		}
    }

    function evt__volver()
	{
        $path_archivo = $this->s__archivo;
		
        if (file_exists($path_archivo) && is_file($path_archivo) && !is_link($path_archivo)) {
			unlink($path_archivo);
		}

        unset($this->s__datos);
        $this->ejecucion_ok = false;

        $this->set_pantalla('pant_inicial');
	}

    //-----------------------------------------------------------------------------------
	//---- JAVASCRIPT -------------------------------------------------------------------
	//-----------------------------------------------------------------------------------

	function extender_objeto_js()
	{
		echo "
		//---- Eventos ---------------------------------------------
		
		{$this->objeto_js}.evt__enviar_datos = function()
		{
			var accion = this.dep('formulario').ef('accion').get_estado();
			
			if (accion == 'E') {
				var mensaje = 'Esta a punto de exportar una encuesta a un archivo JSON ¿Desea continuar?';
			} else {
				var mensaje = 'Esta a punto de importar una encuesta a una Unidad de Gestión ¿Desea continuar?';
			}
			
			return confirm(mensaje);
		}
		";
	}

}
?>