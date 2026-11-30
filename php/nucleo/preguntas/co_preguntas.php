<?php

class co_preguntas 
{
    protected $preguntas = [];
    protected $componentes = [];
    
    function get_pregunta($pregunta)
    {
        if (isset($this->preguntas[$pregunta])) {
            return $this->preguntas[$pregunta];
        }
        
        $pregunta = kolla_db::quote($pregunta);
        
        $sql = "SELECT  *
                FROM 	sge_pregunta
                WHERE   pregunta = $pregunta";
        
        $res = kolla_db::consultar_fila($sql);
        
        if ($res) {
            $this->preguntas[$pregunta] = $res;
        }
        
        return $res;
    }
    
    function es_pregunta_receptora_cascada($pregunta)
    {
        $pregunta = kolla_db::quote($pregunta);
        
        $sql = "SELECT  COUNT(sge_pregunta_cascada.pregunta_disparadora) AS cant
                FROM    sge_pregunta_cascada
                WHERE   sge_pregunta_cascada.pregunta_receptora = $pregunta";
        
        $res = kolla_db::consultar_fila($sql);
        
        if ($res['cant'] > 0) {
            return true;
        } else {
            return false;
        }
    }
    
    static function es_pregunta_dependiente_encuesta_definicion($encuesta_definicion)
    {
        $encuesta_definicion = kolla_db::quote($encuesta_definicion);
        
        $sql = "
            SELECT
                COUNT(d.encuesta_definicion) AS cant
            FROM
                sge_encuesta_definicion d
            WHERE
                    d.encuesta_definicion = $encuesta_definicion
                AND EXISTS (
                        SELECT  1
                        FROM    sge_pregunta_cascada c
                        WHERE   c.pregunta_receptora = d.pregunta
                    )";
        
        $res = kolla_db::consultar_fila($sql);
        
        return $res['cant'] > 0;
    }
    
    function get_pregunta_dependiente_calculo_anios($pregunta)
    {
        $pregunta = kolla_db::quote($pregunta);
        
        $sql = "SELECT  sge_pregunta.*
				FROM 	sge_pregunta,
                        sge_pregunta_cascada
				WHERE   sge_pregunta_cascada.pregunta_disparadora = $pregunta
                AND     sge_pregunta_cascada.pregunta_receptora = sge_pregunta.pregunta";
        
		return kolla_db::consultar_fila($sql);
    }
    
    static function get_pregunta_dependiente_encuesta($encuesta_definicion)
    {
        $encuesta_definicion = kolla_db::quote($encuesta_definicion);

        $sql = "
            SELECT
                receptora.*
            FROM
                sge_encuesta_definicion AS receptora
                JOIN (	
                    SELECT
                        sge_encuesta_definicion.encuesta_definicion as definicion_disparadora, 
                        sge_encuesta_definicion.encuesta, 
                        sge_encuesta_definicion.bloque, 
                        sge_encuesta_definicion.pregunta id_disparadora, 
                        sge_encuesta_definicion.orden orden_disparadora,
                        sge_pregunta_cascada.pregunta_disparadora, 
                        sge_pregunta_cascada.pregunta_receptora
                    FROM
                        sge_pregunta_cascada
                        JOIN sge_encuesta_definicion ON sge_pregunta_cascada.pregunta_disparadora = sge_encuesta_definicion.pregunta
                    WHERE
                        sge_encuesta_definicion.encuesta_definicion = $encuesta_definicion
                ) AS disparadora ON
                            receptora.pregunta = disparadora.pregunta_receptora 
                        AND receptora.bloque = disparadora.bloque
                        AND receptora.orden = disparadora.orden_disparadora + 1";

        toba::logger()->error($sql);
        
		return kolla_db::consultar_fila($sql);
    }
    
    function get_secuencia_preguntas()
    {
        return toba::db()->recuperar_secuencia('sge_pregunta_seq');
    }
    
    function get_preguntas_fila_cuadro($pregunta_encabezado)
    {
        $pregunta_encabezado = kolla_db::quote($pregunta_encabezado);
        
        $sql = "SELECT      sge_pregunta_cuadro.pregunta_fila,
                            sge_pregunta.nombre
                FROM        sge_pregunta_cuadro
                                LEFT JOIN sge_pregunta ON sge_pregunta_cuadro.pregunta_fila = sge_pregunta.pregunta
                WHERE       sge_pregunta_cuadro.pregunta_encabezado = $pregunta_encabezado
                ORDER BY    sge_pregunta_cuadro.pregunta_fila";
        
        return kolla_db::consultar($sql);
    }
    
    function get_componente($numero)
    {
        if (isset($this->componentes[$numero])) {
            return $this->componentes[$numero];
        }
        
        $numero = quote($numero);
        
        $sql = "
            SELECT
                sge_componente_pregunta.*
            FROM
                sge_componente_pregunta
            WHERE
                numero = $numero";
        
        $res = kolla_db::consultar_fila($sql);
        
        $this->componentes[$numero] = $res;
        
        return $res;
    }
    
}
