<?php

class co_encuestas
{
    /**
     * Retorna un listado de bloques de una encuesta
     * 
     * @param integer $encuesta
     * @param string $unidad_gestion
     * @return array
     */
    function get_bloques($encuesta)
    {
        $encuesta = toba::db()->quote($encuesta);
        
        $sql = "SELECT  sge_bloque.bloque,
                        sge_bloque.nombre AS bloque_nombre,
                        sge_bloque.descripcion AS bloque_descripcion,
                        sge_bloque.orden AS bloque_orden
                FROM	sge_bloque
                WHERE	EXISTS(
                            SELECT  1
                            FROM    sge_encuesta_definicion 
                                    JOIN sge_encuesta_atributo ON sge_encuesta_definicion.encuesta = sge_encuesta_atributo.encuesta
                            WHERE       sge_encuesta_definicion.bloque = sge_bloque.bloque 
                                    AND sge_encuesta_atributo.encuesta = $encuesta)
                ORDER BY
                        bloque_orden";
        
        return kolla_db::consultar($sql);
    }
    
    function get_bloques_preguntas($encuesta, $bloque, $unidad_gestion)
    {
        $encuesta       = toba::db()->quote($encuesta);
        $bloque         = toba::db()->quote($bloque);
        $unidad_gestion = toba::db()->quote($unidad_gestion);
        
        $sql = "SELECT  sea.encuesta,
                        sea.nombre,
                        sea.descripcion,

                        sea.texto_preliminar,
                        sea.implementada,
                        sea.estado,
                        sea.unidad_gestion,

                        sb.bloque,
                        sb.nombre as bloque_nombre,
                        sb.descripcion as bloque_descripcion,
                        sb.orden as bloque_orden,

                        sp.pregunta,
                        sp.nombre as pregunta_nombre,
                        sp.componente_numero,
                        sp.tabla_asociada,
                        sp.tabla_asociada_codigo,
                        sp.tabla_asociada_descripcion,
                        sp.tabla_asociada_orden_campo,
                        sp.tabla_asociada_orden_tipo,
                        sp.descripcion_resumida,
                        
                        CASE WHEN scp.tipo = 'A'
                            THEN 'S'
                            ELSE 'N'
                        END AS es_libre,
                        CASE 
                            WHEN sp.componente_numero IN (2,4,5) THEN 'S'
                            ELSE 'N'
                        END AS es_multiple,
                        
                        sed.obligatoria, 
                        sed.orden as pregunta_orden,
                        
                        scp.componente
                FROM    sge_encuesta_atributo AS sea 
                        JOIN sge_encuesta_definicion AS sed on sea.encuesta = sed.encuesta
                        JOIN sge_bloque AS sb ON sed.bloque = sb.bloque AND sb.bloque = $bloque
                        JOIN sge_pregunta AS sp ON sed.pregunta = sp.pregunta AND sea.unidad_gestion = sp.unidad_gestion
                        JOIN sge_componente_pregunta AS scp ON scp.numero = sp.componente_numero
                WHERE       sea.encuesta = $encuesta
                        AND sea.unidad_gestion = $unidad_gestion";
        
        return kolla_db::consultar($sql);
    }
    
    /**
     * Obtiene definidas para una pregunta.
     * Se llama a este método desde la consulta rest, con todos los datos ya validados (encuesta, bloque, pregunta, ug).
     * Por este motivo acá no se valida nada.
     * 
     * @param array $pregunta Definición completa de una pregunta en sge_pregunta
     * @return array
     */
    function get_bloques_preguntas_respuestas($pregunta)
    {   
        if (!is_null($pregunta['tabla_asociada']) && $pregunta['tabla_asociada'] != '') {
            $orden = $pregunta['tabla_asociada_orden_campo'] == 'codigo' ? $pregunta['tabla_asociada_codigo'] : $pregunta['tabla_asociada_descripcion'];
            
            $sql = "SELECT  {$pregunta['tabla_asociada_codigo']} AS respuesta,
                            {$pregunta['tabla_asociada_descripcion']} AS respuesta_valor
                    FROM    {$pregunta['tabla_asociada']}
                    ORDER BY
                            $orden {$pregunta['tabla_asociada_orden_tipo']}";
                            
            return toba::db()->consultar($sql);
        } else if ($pregunta['tipo'] == 'C') {
            $sql = "SELECT	sge_respuesta.respuesta,
                            sge_respuesta.valor_tabulado AS respuesta_valor
                    FROM	sge_respuesta
                            JOIN sge_pregunta_respuesta ON sge_pregunta_respuesta.respuesta = sge_respuesta.respuesta AND sge_pregunta_respuesta.pregunta = {$pregunta['pregunta']}";
                            
            return toba::db()->consultar($sql);
        } else {
            return [['respuesta' => null, 'respuesta_valor' => null]];
        }
    }
}