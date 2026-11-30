<?php

class kolla_migracion_4_7_1 extends kolla_migracion
{
    
    function negocio__42964()
    {
        $sql = "-- Se elimina Formosa
                DELETE FROM mug_localidades WHERE dpto_partido IN (SELECT dpto_partido FROM mug_dptos_partidos WHERE provincia = 5401);
                DELETE FROM mug_dptos_partidos WHERE provincia = 5401;
                DELETE FROM mug_provincias WHERE provincia = 5401;

                -- Se elimina Capital Federal
                DELETE FROM mug_localidades WHERE dpto_partido IN (SELECT dpto_partido FROM mug_dptos_partidos WHERE provincia = 5403);
                DELETE FROM mug_dptos_partidos WHERE provincia = 5403;
                DELETE FROM mug_provincias WHERE provincia = 5403;

                -- Se actualiza el nombre de Capital Federal
                UPDATE mug_provincias SET nombre = 'Ciudad Autónoma de Buenos Aires' WHERE provincia = 5402;
                ";
        
        $this->get_db()->ejecutar($sql);
    }
    
    function negocio__43012()
    {
        $sql = "ALTER TABLE int_persona ALTER COLUMN usuario TYPE character varying;
                ALTER TABLE int_persona ALTER COLUMN clave TYPE character varying;
                ALTER TABLE int_persona ALTER COLUMN autentificacion TYPE character varying;
                ALTER TABLE int_persona ALTER COLUMN apellidos TYPE character varying;
                ALTER TABLE int_persona ALTER COLUMN nombres TYPE character varying;
                ALTER TABLE int_persona ALTER COLUMN pais_documento TYPE character varying;
                ALTER TABLE int_persona ALTER COLUMN tipo_documento TYPE character varying;
                ALTER TABLE int_persona ALTER COLUMN nro_documento TYPE character varying;
                ALTER TABLE int_persona ALTER COLUMN sexo TYPE character varying;
                ALTER TABLE int_persona ALTER COLUMN fecha_nac TYPE character varying;
                ALTER TABLE int_persona ALTER COLUMN email TYPE character varying;
                ";
        
        $this->get_db()->ejecutar($sql);
    }
    
}