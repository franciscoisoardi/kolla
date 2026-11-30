<?php

class comprobante_config 
{
    protected $titulo;
    protected $mensaje;
    protected $path_imagen;
    protected $path_imagen_original; // Para eliminar si es necesario
    protected $permite_descarga;
    protected $permite_descarga_respuestas;
    protected $permite_envio_email;
    protected $eliminar_imagen = false;
            
    /**
     * Arreglo con datos de configuración válidos.
     * 
     * @param array $datos
     * @throws toba_error
     */
    function __construct($datos=null)
    {
        $res = parametros::get_parametro($this->get_seccion_config(), $this->get_parametro_config());
        
        if (is_null($datos)) {
            $json = json_decode($res['valor'], true);

            if (!$json) {
                toba::logger()->error('Error JSON: '.json_last_error());

                throw new toba_error('Datos de configuración no válidos. Revise el log.');
            }

            $datos = array_map(fn($item) => mb_convert_encoding($item, 'ISO-8859-1', 'UTF-8'), $json);
        }
        
        $this->cargar_desde_arreglo($datos);
        
        if (!empty($this->path_imagen)) {
            $this->path_imagen_original = $this->path_imagen;
        }
    }
    
    function get_seccion_config()
    {
        return 'COMPROBANTE';
    }
    
    function get_parametro_config()
    {
        return 'configuracion_global';
    }
    
    function set_titulo($titulo)
    {
        $this->titulo = $titulo;
    }
    
    function get_titulo()
    {
        return $this->titulo;
    }
    
    function set_mensaje($mensaje)
    {
        $this->mensaje = $mensaje;
    }
    
    function get_mensaje()
    {
        return $this->mensaje;
    }
    
    function set_imagen($imagen)
    {
        $this->path_imagen = $imagen;
    }
    
    function get_imagen()
    {
        return $this->path_imagen;
    }
    
    function get_imagen_original()
    {
        return $this->path_imagen_original;
    }
    
    function set_permite_descarga($permite)
    {
        $this->permite_descarga = $permite;
    }
    
    function get_permite_descarga()
    {
        return $this->permite_descarga;
    }
    
    function set_permite_descarga_respuestas($permite)
    {
        $this->permite_descarga_respuestas = $permite;
    }
    
    function get_permite_descarga_respuestas()
    {
        return $this->permite_descarga_respuestas;
    }
    
    function set_permite_envio_email($permite)
    {
        $this->permite_envio_email = $permite;
    }
    
    function get_permite_envio_email()
    {
        return $this->permite_envio_email;
    }
    
    function cargar_desde_arreglo($datos)
    {
        if (isset($datos['titulo'])) {
            $this->set_titulo($datos['titulo']);
        }
        if (isset($datos['mensaje'])) {
            $this->set_mensaje($datos['mensaje']);
        }
        if (isset($datos['path_imagen'])) {
            $this->set_imagen($datos['path_imagen']);
        }
        if (isset($datos['permite_descarga'])) {
            $this->set_permite_descarga($datos['permite_descarga']);
        }
        if (isset($datos['permite_descarga_respuestas'])) {
            $this->set_permite_descarga_respuestas($datos['permite_descarga_respuestas']);
        }
        if (isset($datos['permite_envio_email'])) {
            $this->set_permite_envio_email($datos['permite_envio_email']);
        }
    }
    
    function set_eliminar_imagen($eliminar)
    {
        $this->eliminar_imagen = $eliminar;
    }
    
    function get_eliminar_imagen()
    {
        return $this->eliminar_imagen;
    }
    
    /**
     * Devuelve la URL de la imagen del comprobante.
     * Para mantener compatibilidad hacia atrás, el archivo se encuentra en una carpeta distinta.
     * 
     * @return string
     */
    function get_url_imagen($original=false)
    {
        $imagen = $original ? $this->get_imagen_original() : $this->get_imagen();
        
        if (empty($imagen)) {
            return null;
        }
        
        if ($imagen == 'logo_univ.jpg') { // Predeterminado
            $res = toba::proyecto()->get_www('img/'.$imagen);
        } else {
            $res = toba::proyecto()->get_www('img/comprobantes/'.$imagen);
        }
        
        return $res;
    }
    
    function get()
    {
        return [
            'titulo' => $this->get_titulo(),
            'mensaje' => $this->get_mensaje(),
            'path_imagen' => $this->get_imagen(),
            'url_imagen' => $this->get_url_imagen(),
            'permite_descarga' => $this->get_permite_descarga(),
            'permite_descarga_respuestas' => $this->get_permite_descarga_respuestas(),
            'permite_envio_email' => $this->get_permite_envio_email(),
        ];
    }
    
    function guardar()
    {   
        if ($this->get_eliminar_imagen()) {
            $url = $this->get_url_imagen(true);

            // Si es el logo predeterminado, no lo borro del sistema de archivos porque se utiliza en otros lugares
            if ($url && basename($url['path']) != 'logo_univ.jpg' && file_exists($url['path'])) {
                unlink($url['path']);
            }
            $this->set_imagen(null);
        }
        
        $datos = $this->get();
        
        // Este dato no va
        unset($datos['url_imagen']);
        
        $comprobante = json_encode(
            array_map(fn($v) => mb_convert_encoding($v, 'UTF-8', 'ISO-8859-1'), $datos),
            JSON_UNESCAPED_UNICODE
        );
        
        if (!$comprobante) {
            toba::logger()->error('Error JSON: '.json_last_error());
            
            throw new toba_error('Datos de configuración no válidos. Revise el log.');
        }
        
        parametros::set_parametro($this->get_seccion_config(), $this->get_parametro_config(), $comprobante);
    }
}
