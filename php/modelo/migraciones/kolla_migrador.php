<?php

require_once(dirname(__FILE__).'/kolla_migracion.php');

class kolla_migrador
{
    protected $desde;
    protected $hasta;
    /**
     *
     * @var toba_base
     */
    protected $db;
    protected $interface;
    
    function __construct($db, $interface)
    {
        $this->db        = $db;
        $this->interface = $interface;
    }
    
    /**
     * @return toba_db_postgres7
     */
    function get_db()
    {
        return $this->db;
    }

    function migrar(toba_version $desde, toba_version $hasta, $usar_transaccion=true)
    {
        $base = new toba_version('3.5.2');
        
        if (!$desde->es_mayor_igual($base)) {
            $mensaje = 'ERROR: Versión mínima requerida para actualizar: 3.5.2';
            
            $this->interface->separador();
            $this->interface->mensaje($mensaje);
            $this->interface->separador();
            
            throw new toba_error($mensaje);
        }
        
        if ($desde->es_igual($hasta)) {
            $mensaje = 'No hay nada para migrar desde '.$desde->get_string_partes('.').' hasta '.$hasta->get_string_partes('.');
            
            $this->interface->separador();
            $this->interface->mensaje($mensaje);
            $this->interface->separador();
            
            throw new toba_error($mensaje);
        }
        
        $this->desde = $desde;
        $this->hasta = $hasta;

        $versiones = $this->get_secuencia_migraciones();

        try {
            if ($usar_transaccion) {
                $this->get_db()->abrir_transaccion();
            }

            foreach ($versiones as $version) {
                $nombre_clase = 'kolla_migracion_'.$version->get_string_partes();

                require_once(dirname(__FILE__).'/'.$nombre_clase.'.php');

                $migracion = new $nombre_clase($this->get_db(), $this->interface);

                $this->interface->mensaje("Migrando a version ".$version->get_string_partes('.'));
                $this->interface->enter();
                
                $migracion->ejecutar_metodos_negocio();
            }
            
            if ($usar_transaccion) {
                $this->get_db()->cerrar_transaccion();
            }

            $this->interface->separador();
            $this->interface->mensaje("Migracion legacy existosa!");
            $this->interface->separador();
        } catch (Exception $e) {
            if ($usar_transaccion) {
                $this->get_db()->abortar_transaccion();
            }
            
            $this->interface->error($e->getMessage());
            $this->interface->error($e->getTrace());
            
            throw $e;
        }
    }
    
    /**
	 * Retorna todas las migraciones disponibles desde la actual hasta la versión HASTA
	 */
	function get_secuencia_migraciones()
	{
        $dir       = dirname(__FILE__);
        $exp       = "/migracion_(.+)\\.php/";
        $archivos  = $this->_get_archivos_migracion($dir, $exp);
		$versiones = array();
		foreach ($archivos as $archivo) {
			$partes = array();
			preg_match($exp, $archivo, $partes);
			$numero = str_replace('_', '.', $partes[1]);
			$version = new toba_version($numero);
            
			if ($this->desde->es_menor($version) && $this->hasta->es_mayor_igual($version)) {
				$versiones[] = $version;
			}
		}
        
		usort($versiones, array('toba_version', 'comparar_versiones'));

		return $versiones;
	}
    
    function get_clase_migracion($version)
    {
        return 'kolla_migracion_'.$version->get_string_partes();
    }
    
    function ejecutar_migracion($version)
    {
        $sql = "SELECT  metodo
                FROM    sge_log_migraciones
                WHERE   NOT metodo IS NULL";
        
        $res = $this->get_db()->consultar($sql);
        
        $metodos = array();
        foreach ($res as $val) {
            $metodos[] = $val['metodo'];
        }
        
        $nombre_clase = $this->get_clase_migracion($version);
        $archivo = $nombre_clase.'.php';
        
        require_once(dirname(__FILE__).'/'.$archivo);
        
        $migracion = new $nombre_clase($this->get_db(), $this->interface);
        $clase = new ReflectionClass($nombre_clase);
        $prefijo = 'negocio__';
        
        foreach ($clase->getMethods() as $metodo) {
            $nombre_metodo = $metodo->getName();
            $nro_metodo = str_replace($prefijo, "", $nombre_metodo);
            $es_metodo = ($nombre_metodo == $prefijo.$nro_metodo);

            $es_pendiente = ($es_metodo && !in_array($nro_metodo, $metodos));

            if ($es_pendiente) {
                try {
                    $metodo->invoke($migracion);
                } catch (Exception $e) {
                    $this->interface->separador();
                    $this->interface->mensaje("ERROR ejecutando el metodo: $nombre_clase::$nombre_metodo");
                    throw $e;
                }
                
                $datos = array(
                    'version' => $version->get_string_partes('.'),
                    'metodo'  => $nro_metodo
                );
                
                $sql = sql_array_a_insert('sge_log_migraciones', $datos);
                
                $this->get_db()->ejecutar($sql);
                
                $this->interface->separador();
                $this->interface->mensaje("Metodo $nombre_metodo: OK!");
            } else if ($es_metodo) {
                $this->interface->separador();
                $this->interface->mensaje("Metodo $nombre_metodo: ignorado");
            }
        }
    }
    
    private function _get_archivos_migracion($directorio, $patron)
    {
        $archivos_ok = array();
        $dir         = opendir($directorio);
        while (false !== ($archivo = readdir($dir))) {
            if ($archivo != ".svn" &&  $archivo != "." && $archivo != "..") {
                $archivos_ok[] = $directorio . '/' . $archivo;
            }
        }
        closedir($dir);
        
        $temp = array();
        foreach($archivos_ok as $archivo) {
            if (preg_match( $patron, $archivo )) {
                $temp[] = $archivo;
            }
        }
        return $temp;
    }
    
    function get_ultima_migracion()
    {
        $this->hasta = new toba_version('100.0.0'); // Pseudo maxint
        $versiones = $this->get_secuencia_migraciones();
        
        if (empty($versiones)) {
            return false; // No hay migraciones
        } else {
            // Me quedo con la última que es la más grande porque ya viene ordenado
            return $versiones[count($versiones)-1];    
        }        
    }
}