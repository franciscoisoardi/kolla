<?php

class kolla_migracion_4_8_2 extends kolla_migracion
{
    function negocio__45753()
    {
        $archivo = $this->get_dir_ddl().'/80_Procesos/190_copiar_encuesta_a_unidad_gestion.sql';
        $this->get_db()->ejecutar_archivo($archivo);
    }
    
}
