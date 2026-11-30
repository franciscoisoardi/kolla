<?php

class kolla_migracion_4_6_0 extends kolla_migracion
{
    function negocio__34796()
    {
        $sql = "CREATE UNIQUE INDEX ix_sistema_externo_nombre ON sge_sistema_externo (nombre)";
        $this->get_db()->ejecutar($sql);
    }

    function negocio__33583()
    {
        //fix en join de la vista para evitar problema con los grupos habilitados en las externas
        $archivo = $this->get_dir_ddl().'/90_Vistas/10_resumen_estado_habilitacion.sql';
        $this->get_db()->ejecutar_archivo($archivo);
    }
    
    
}
