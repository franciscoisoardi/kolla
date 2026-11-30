<?php

class kolla_migracion_4_7_0 extends kolla_migracion
{
    function negocio__42128()
    {
        //Se modifica el tipo de dato del campo nombre_abreviado de acuerdo a como esta definido en Guaraní
        $sql = "ALTER TABLE mug_localidades
                ALTER COLUMN nombre_abreviado TYPE varchar(60);";
        
        $this->get_db()->retrasar_constraints(false); // De lo contrario falla por triggers pendientes
        $this->get_db()->ejecutar($sql);
        
        $sql = "SELECT * FROM mug_dptos_partidos WHERE dpto_partido = 5498000";
        
        $res = $this->get_db()->consultar_fila($sql);
        
        // Bugfix
        if (!$res) {
            $sql = "INSERT INTO mug_dptos_partidos (dpto_partido, nombre, provincia, estado) VALUES ( 5498000, 'Jurisdicción Federal de la Republica Argentina', 5498, 'A' )";
            $this->get_db()->ejecutar($sql);
        }
        
        //Se insertan los nuevos registros en las tablas mug
        $dir_actualizacion = $this->get_dir_datos_actualizaciones()."/4_6_1";
        
        $archivos = array (
            $dir_actualizacion."/mug_paises.sql",
            $dir_actualizacion."/mug_provincias.sql",
            $dir_actualizacion."/mug_dptos_partidos.sql",
            $dir_actualizacion."/mug_localidades.sql"
        );

        foreach ($archivos as $archivo) {
            $this->get_db()->ejecutar_archivo($archivo);
        }
    }
    
    function negocio__42407()
    {
        $sql = "CREATE TABLE sge_sexo
                (
                    sexo character varying(2) NOT NULL,
                    nombre character varying(100) NOT NULL,
                    PRIMARY KEY (sexo)
                )";
        
        $this->get_db()->ejecutar($sql);
        
        $sql = "INSERT INTO sge_sexo (sexo, nombre) VALUES ('M', 'Masculino');
                INSERT INTO sge_sexo (sexo, nombre) VALUES ('F', 'Femenino');
                INSERT INTO sge_sexo (sexo, nombre) VALUES ('X', 'No Binario');
                INSERT INTO sge_sexo (sexo, nombre) VALUES ('ND', 'No Declara');";
        
        $this->get_db()->ejecutar($sql);
        
        $sql = "ALTER TABLE sge_encuestado
                ALTER COLUMN sexo TYPE character varying(2);";
        
        $this->get_db()->ejecutar($sql);
        
        $sql = "ALTER TABLE sge_encuestado
                DROP CONSTRAINT ck_sge_encuestado_sexo;";
        
        $this->get_db()->ejecutar($sql);
        
        $sql = "UPDATE  sge_encuestado
                SET     sexo = 'ND'
                WHERE   NOT sexo IN ('F','M') OR sexo IS NULL;"; // Todo lo que no se declaró

        $this->get_db()->ejecutar($sql);
        
        $sql = "ALTER TABLE IF EXISTS sge_encuestado
                ADD FOREIGN KEY (sexo)
                REFERENCES sge_sexo (sexo) MATCH SIMPLE
                ON UPDATE NO ACTION
                ON DELETE NO ACTION;";
        
        $this->get_db()->ejecutar($sql);
    }
    
    function negocio__42101()
    {
        $sql = "ALTER TABLE sge_pregunta
                ADD COLUMN  minimo_selecciones integer,
                ADD COLUMN  maximo_selecciones integer;
                ";
        
        $this->get_db()->ejecutar($sql);
    }
    
    function negocio__42665()
    {
        $sql = "ALTER TABLE IF EXISTS sge_pregunta
                ADD COLUMN expandir_ayuda boolean DEFAULT FALSE;";
        
        $this->get_db()->ejecutar($sql);
    }
    
    function negocio__42279()
    {
        $dir = $this->get_dir_ddl();
        
        $archivo = $dir.'/80_Procesos/190_copiar_encuesta_a_unidad_gestion.sql';

        $this->get_db()->ejecutar_archivo($archivo);
        
        $archivo = $dir.'/80_Procesos/250_importar_encuesta_a_unidad_gestion.sql';
        
        $this->get_db()->ejecutar_archivo($archivo);
    }
    
    function negocio__42737()
    {
        $sql = "SELECT setval('sge_tabla_asociada_seq', max(tabla_asociada) + 1) as nuevo FROM sge_tabla_asociada";
        
        $this->get_db()->ejecutar($sql);
        
        $sql = "SELECT setval('sge_tabla_externa_seq', max(tabla_externa) + 1) as nuevo FROM sge_tabla_externa";
        
        $this->get_db()->ejecutar($sql);
    }
    
}