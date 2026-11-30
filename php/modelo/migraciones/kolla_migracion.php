<?php

class kolla_migracion 
{

    /**
     * @var toba_db_postgres7
     */
    protected $db;
    protected $interface;

    function __construct($db, $interface)
    {
        $this->db        = $db;
        $this->interface = $interface;
        $this->ini();
    }
    
    /**
     * @return toba_db_postgres7
     */
    function get_db()
    {
        return $this->db;
    }
    
    /**
     * Ventana para poder hacer cosas antes que cualquier cambio
     */
    function ini()
    {   
    }

    function set_interface($interface)
    {
        $this->interface = $interface;
    }

    function es_consola()
    {
        return (php_sapi_name() === 'cli');
    }
    
    function get_dir_ddl() {
        
        if ($this->es_consola()) {
            $dir = toba::proyecto()->get_path().'/sql/ddl/';
        } else {
            $dir = inst::configuracion()->get_dir_inst_aplicacion().'/sql/ddl/';
        }
        return $dir;
    }
    
    function get_dir_juegos_de_datos() {
        
        if ($this->es_consola()) {
            $dir = toba::proyecto()->get_path().'/sql/datos/juegos_de_datos';
        } else {
            $dir = inst::configuracion()->get_dir_inst_aplicacion().'/sql/datos/juegos_de_datos';
        }
        return $dir;
    }
    
    function get_dir_datos_base() {
        
        if ($this->es_consola()) {
            $dir = toba::proyecto()->get_path().'/sql/datos/base';
        } else {
            $dir = inst::configuracion()->get_dir_inst_aplicacion().'/sql/datos/base';
        }
        return $dir;
    }
    
    function get_dir_datos_actualizaciones() {
        
        if ($this->es_consola()) {
            $dir = toba::proyecto()->get_path().'/sql/datos/actualizaciones';
        } else {
            $dir = inst::configuracion()->get_dir_inst_aplicacion().'/sql/datos/actualizaciones';
        }
        return $dir;
    }
    
    function ejecutar_metodos_negocio()
    {
        foreach (get_class_methods($this) as $metodo) {
            $es_metodo_negocio = ($metodo == 'negocio__' || strpos($metodo, 'negocio__') === 0);

            if ($es_metodo_negocio) {
                $this->interface->mensaje($metodo);
                $this->{$metodo}();
                $this->interface->progreso_fin();
            }
        }
    }
    
    function migrar_tablas_arau($version)
    {
        // Renombro las tablas actuales para posteriores correcciones que se deban hacer
        $sql = "
            DROP TABLE IF EXISTS arau_instituciones_backup CASCADE;
            DROP TABLE IF EXISTS arau_responsables_academicas_backup CASCADE;
            DROP TABLE IF EXISTS arau_titulos_backup CASCADE;
            ALTER TABLE arau_instituciones RENAME TO arau_instituciones_backup;
            ALTER TABLE arau_responsables_academicas RENAME TO arau_responsables_academicas_backup;
            ALTER TABLE arau_titulos RENAME TO arau_titulos_backup;";
        
        $this->get_db()->ejecutar($sql);
        
        $this->actualizar_tablas_araucano($this->get_dir_datos_actualizaciones().'/'.$version);
    }
    
    private function crear_tablas_araucano()
    {
        $sql = "
            CREATE TABLE arau_responsables_academicas
            (
                ra_araucano integer NOT NULL,
                nombre varchar(255) NOT NULL,
                institucion_araucano integer
            );
            
            CREATE TABLE arau_titulos
            (
                titulo_araucano integer NOT NULL,
                nombre varchar(255) NOT NULL,
                tipo_titulo Varchar(5)
            );
            
            CREATE TABLE arau_instituciones
            (
                institucion_araucano integer NOT NULL,
                nombre varchar(255) NOT NULL
            );";
        
        $this->get_db()->ejecutar($sql);
    }
    
    /**
     * Se toma los archivos facultad.txt, titulos.txt y universidad.txt ( archivos CSV )
     * y se arman los archivos SQL que encargaran de la actualización. 
     * @param $dir Directorio donde deberian encontrarse los archivos
     * @throws toba_error si no estan los archivos txt
     */
    function actualizar_tablas_araucano($dir)
    {
        // Verifico que se encuentren los archivos necesarios
        $facultad_resource = fopen($dir.'/facultad.txt', 'r');
        $titulo_resource = fopen($dir.'/titulos.txt', 'r');
        $universidad_resource = fopen($dir.'/universidad.txt', 'r');
        
        if (!$facultad_resource || !$titulo_resource || !$universidad_resource ) {
            throw new toba_error("No se encontraron los archivos o no se pudieron leer");
        }
        
        $this->crear_tablas_araucano();

        // Responsables académicas
        fgetcsv($facultad_resource, 0, '|');
        $sql = '';
        while (($data = fgetcsv($facultad_resource, 0, '|')) !== FALSE) {
            $datos = [
                'ra_araucano' => $data[0],
                'nombre' => $data[2],
                'institucion_araucano' => $data[7],
            ];
            
            $sql .= sql_array_a_insert('arau_responsables_academicas', $datos, $this->get_db());
        }

        // Títulos
        fgetcsv($titulo_resource, 0, '|');
        while (($data = fgetcsv($titulo_resource, 0, '|')) !== FALSE) {
            $datos = [
                'titulo_araucano' => $data[0],
                'nombre' => $data[1],
                'tipo_titulo' => $data[2],
            ];
            
            $sql .= sql_array_a_insert('arau_titulos', $datos, $this->get_db());
        }

        // Universidades
        fgetcsv($universidad_resource, 0, '|');
        while (($data = fgetcsv($universidad_resource, 0, '|')) !== FALSE) {
            $datos = [
                'institucion_araucano' => $data[0],
                'nombre' => $data[2]
            ];
            
            $sql .= sql_array_a_insert('arau_instituciones', $datos, $this->get_db()); 
        }
        
        $this->get_db()->ejecutar($sql);
    }
    
}