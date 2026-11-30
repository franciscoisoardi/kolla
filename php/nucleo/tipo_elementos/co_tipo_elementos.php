<?php

class co_tipo_elementos 
{

    function get_listado_rest($where = '', $order='', $limit = '', $filtro = array())
    {
		$from = '';
        
        $sql = "SELECT  sge_tipo_elemento.*
                FROM    sge_tipo_elemento
                WHERE   $where
                        $order
                        $limit";
        
        return kolla_db::consultar($sql);
    }

    function get_tipo_elemento_id_externo($sistema, $id_externo, $unidad_gestion)
    {
        $id_externo     = kolla_db::quote($id_externo);
        $unidad_gestion = kolla_db::quote($unidad_gestion);
        $sistema        = (int) $sistema;

        $sql = "SELECT  sge_tipo_elemento.*
        FROM    sge_tipo_elemento
        WHERE   tipo_elemento_externo = {$id_externo}
                AND sistema = {$sistema}
                AND unidad_gestion = {$unidad_gestion}";

        return kolla_db::consultar_fila($sql);
    }
    
    /**
     * Retorna la descripcion de un tipo de elemento dado su id
     */
    static function get_tipo_elemento_descripcion($id = null)
    {
        $where = array('TRUE');

        if (isset($id)) {
            $id = kolla_db::quote($id);
            $where[] = "tipo_elemento = $id";
        }

        $where = implode(' AND ', $where);

        $sql = "SELECT  *
                FROM    sge_tipo_elemento
                WHERE	$where
            ";

        $resultado = kolla_db::consultar_fila($sql);

        if (!empty($resultado)) {
            return $resultado['descripcion'];
        }
    }

}
