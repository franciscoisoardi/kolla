<?php

class dba 
{
    protected $sql = [];
    protected $db;
    protected $parametros;
    protected $ejecutar;
    protected $interface;
    
    function __construct($super_usuario, $clave, $ejecutar, $interface)
    {
        $this->ejecutar  = $ejecutar;
        $this->interface = $interface;
        
        // Cambia la definicion de la conexion y fuerza la reconexion
        $id_base          = toba::instancia()->get_id().' kolla kolla';
        $this->parametros = toba_dba::get_parametros_base($id_base);

        $this->parametros['usuario'] = $super_usuario;
        $this->parametros['clave']   = $clave;
        
        toba_dba::set_parametros_base($id_base, $this->parametros);

        $this->db = toba_dba::get_db($id_base, false);
    }
    
    function permisos_simple($usuario)
    {
        // Inicializo variables
        $base        = $this->parametros['base'];
        $schema      = $this->parametros['schema'];
        $schema_toba = toba::instancia()->get_db()->get_schema();

        $schemas = [
            $schema, // Base de negocio
            $schema_toba, // Base de instancia de toba
            $schema_toba.'_logs', // Base de logs de toba
        ];
        
        $this->sql[] = "BEGIN;";
        $this->sql[] = "REVOKE GRANT OPTION FOR ALL PRIVILEGES ON DATABASE {$this->parametros['base']} FROM $usuario CASCADE;";
        $this->sql[] = "ALTER ROLE $usuario NOSUPERUSER;";
        $this->sql[] = "ALTER ROLE $usuario SET search_path = '$schema, public';";
        $this->sql[] = "GRANT ALL PRIVILEGES ON DATABASE $base TO $usuario;";
        $this->sql[] = "ALTER DATABASE $base OWNER TO $usuario;";
        
        foreach ($schemas as $schema) :
            // GRANTS
            $this->sql[] = "GRANT ALL PRIVILEGES ON SCHEMA $schema TO $usuario;";
            $this->sql[] = "GRANT ALL PRIVILEGES ON ALL TABLES IN SCHEMA $schema TO $usuario;";
            $this->sql[] = "GRANT ALL PRIVILEGES ON ALL SEQUENCES IN SCHEMA $schema TO $usuario;";
            $this->sql[] = "GRANT ALL PRIVILEGES ON ALL ROUTINES IN SCHEMA $schema TO $usuario;";

            $this->sql[] = "ALTER SCHEMA $schema OWNER TO $usuario;";
            
            $this->alter_owner_tablas($usuario, $schema);
            $this->alter_owner_secuencias($usuario, $schema);
            $this->alter_owner_funciones($usuario, $schema);
            $this->alter_owner_vistas($usuario, $schema);
        endforeach;
        
        $this->sql[] = "COMMIT;";
        
        $path = toba::proyecto()->get_path_temp().'/cambiar_permisos_base.sql';
        
        $handle = fopen($path, 'w+');
        fwrite($handle, implode(PHP_EOL, $this->sql));
        fclose($handle);
        
        if ($this->ejecutar) {
            try {
                $this->interface->mensaje('Se ejecuta archivo: '.$path);
                $this->db->ejecutar_archivo($path);
                $this->interface->mensaje('Los cambios en la base se realizaron correctamente');
            } catch(toba_error_db $e) {
                toba::logger()->error($e->getMessage());
                throw $e;
            }
        } else {
            $this->interface->mensaje('Se genero un script en: '.$path);
        }
    }
    
    private function alter_owner_tablas($usuario, $schema)
	{
		$tablas = $this->get_tablas($schema);
		
		if (!empty($tablas)) {
			foreach ($tablas as $tabla) {
                $this->sql[] = "ALTER TABLE $schema.{$tabla['tabla']} OWNER TO $usuario;";
			}
		}
	}
    
    private function alter_owner_secuencias($usuario, $schema)
	{
		$secuencias = $this->get_secuencias($schema);
		
		if (!empty($secuencias)) {
			foreach ($secuencias as $secuencia) {
                $this->sql[] = "ALTER SEQUENCE $schema.{$secuencia['secuencia']} OWNER TO $usuario;";
			}
		}
	}
    
    private function alter_owner_funciones($usuario, $schema)
	{
		$funciones = $this->get_funciones($schema);
		
		if (!empty($funciones)) {
			foreach ($funciones as $funcion) {
                $this->sql[] = "ALTER FUNCTION $schema.{$funcion['funcion']} OWNER TO $usuario;";
			}
		}
	}
    
    private function alter_owner_vistas($usuario, $schema)
	{
		$vistas = $this->get_vistas($schema);
		
		if (!empty($vistas)) {
			foreach ($vistas as $vista) {
                $this->sql[] = "ALTER VIEW $schema.{$vista['vista']} OWNER TO $usuario;";
			}
		}
	}
    
    /*
     * Información
     */
    
    private function get_tablas($schema)
	{
        $schema = toba::db()->quote($schema);
        
		$sql = "SELECT  relname AS tabla
				FROM	pg_catalog.pg_class c
                        LEFT JOIN pg_catalog.pg_user u ON u.usesysid = c.relowner
                        LEFT JOIN pg_catalog.pg_namespace n ON n.oid = c.relnamespace
				WHERE       c.relkind = 'r'::char
                        AND n.nspname = $schema
				ORDER BY
					relname";
        
		return toba::db()->consultar($sql);
	}
    
    private function get_secuencias($schema)
	{
        $schema = toba::db()->quote($schema);
        
		$sql = "SELECT  relname AS secuencia
				FROM	pg_catalog.pg_class c
                        LEFT JOIN pg_catalog.pg_user u ON u.usesysid = c.relowner
                        LEFT JOIN pg_catalog.pg_namespace n ON n.oid = c.relnamespace
				WHERE   	c.relkind = 'S'::char
                        AND n.nspname = $schema
				ORDER BY
                        relname";
        
		return toba::db()->consultar($sql);
	}
    
    private function get_funciones($schema)
	{
        $schema = toba::db()->quote($schema);
        
		$sql = "SELECT  p.proname AS funcion
                FROM    pg_catalog.pg_proc p
                        JOIN pg_catalog.pg_namespace n ON n.oid = p.pronamespace 
                WHERE   n.nspname = $schema
				ORDER BY
					funcion";
        
		return toba::db()->consultar($sql);
	}
    
    private function get_vistas($schema)
	{
        $schema = toba::db()->quote($schema);
        
		$sql = "SELECT  relname AS vista
				FROM	pg_catalog.pg_class c
                        LEFT JOIN pg_catalog.pg_user u ON u.usesysid = c.relowner
                        LEFT JOIN pg_catalog.pg_namespace n ON n.oid = c.relnamespace
				WHERE       c.relkind = 'v'::char
                        AND n.nspname = $schema
				ORDER BY
                        relname";
        
		return toba::db()->consultar($sql);
	}
        
}