<?php

class parametros 
{

    static function get_parametro($seccion, $parametro)
    {
        $seccion   = toba::db()->quote($seccion);
        $parametro = toba::db()->quote($parametro);
        
        $sql = "
            SELECT
                sge_parametro_configuracion.*
            FROM
                sge_parametro_configuracion
            WHERE
                    seccion = $seccion
                AND parametro = $parametro";
        
        return toba::db()->consultar_fila($sql);
    }
    
    static function set_parametro($seccion, $parametro, $valor)
    {
        $dato = self::get_parametro($seccion, $parametro);
        
        if ($dato) {
            $sql = sql_array_a_update('sge_parametro_configuracion', ['valor' => $valor], ['seccion' => $seccion, 'parametro' => $parametro]);
        } else {
            $sql = sql_array_a_insert('sge_parametro_configuracion', ['seccion' => $seccion, 'parametro' => $parametro, 'valor' => $valor]);
        }
        
        toba::db()->ejecutar($sql);
    }
}
