<?php

class act_encuestas
{
	function insertar_encuesta_definicion($encuesta, $bloque, $pregunta, $orden, $obligatoria)
	{
		$sql = "INSERT INTO	sge_encuesta_definicion (encuesta, bloque, pregunta, orden, obligatoria)
    			VALUES 		($encuesta, {$bloque}, {$pregunta}, {$orden}, {$obligatoria})
				";
		
		kolla_db::ejecutar($sql);
	}
	
	function insertar_bloque($nombre, $descripcion, $orden)
	{
		$sql = "INSERT INTO	sge_bloque (nombre, descripcion, orden)
				VALUES       ({$nombre}, {$descripcion}, {$orden})
				RETURNING 	*
				";
		
        kolla_db::ejecutar($sql);
	}
	
    static function mover_encuesta($encuesta, $unidad_gestion)
	{
        $encuesta = kolla_db::quote($encuesta);
        $unidad_gestion = kolla_db::quote($unidad_gestion);
        
		$sql = "SELECT  *
				FROM    mover_encuesta_a_unidad_gestion({$encuesta}, {$unidad_gestion})
				";
		
        return kolla_db::ejecutar($sql);
	}
    
    static function copiar_encuesta($encuesta, $unidad_gestion)
	{
        $encuesta = kolla_db::quote($encuesta);
        $unidad_gestion = kolla_db::quote($unidad_gestion);
        
		$sql = "SELECT  *
				FROM    copiar_encuesta_a_unidad_gestion({$encuesta}, {$unidad_gestion})
				";
		
        return kolla_db::ejecutar($sql);
	}
    
    static function importar_encuesta($unidad_gestion)
	{
        $unidad_gestion = kolla_db::quote($unidad_gestion);
        
		$sql = "SELECT  *
				FROM    importar_encuesta_a_unidad_gestion({$unidad_gestion})
				";
		
        return kolla_db::ejecutar($sql);
	}
    
    function actualizar_implementada_encuesta($encuesta, $implementada)
    {
		$encuesta = kolla_db::quote($encuesta);
        $implementada = kolla_db::quote($implementada);
        
        $sql = "UPDATE  sge_encuesta_atributo
                SET     implementada = $implementada
			    WHERE   encuesta = $encuesta";
        
		kolla_db::ejecutar($sql);
	}
    
    function insertar_pregunta($nombre, $componente_numero, $unidad_gestion, $descripcion_resumida, $oculta = 'N', $tabla_asociada = null, $tabla_asociada_codigo = null, $tabla_asociada_descripcion = null, $tabla_asociada_orden_campo = null, $tabla_asociada_orden_tipo = null, $dependiente_cuadro = 'N')
    {
        $nombre               = kolla_db::quote($nombre);
        $componente_numero    = kolla_db::quote($componente_numero);
        $unidad_gestion       = kolla_db::quote($unidad_gestion);
        $descripcion_resumida = kolla_db::quote($descripcion_resumida);
        $oculta               = kolla_db::quote($oculta);
        $dependiente_cuadro   = kolla_db::quote($dependiente_cuadro);
        
        if (is_null($tabla_asociada)) {
            $sql = "INSERT INTO	sge_pregunta (nombre, componente_numero, unidad_gestion, descripcion_resumida, oculta, dependiente_cuadro)
                    VALUES 		({$nombre}, {$componente_numero}, {$unidad_gestion}, {$descripcion_resumida}, {$oculta}, {$dependiente_cuadro})
                    ";
        } else {
            $tabla_asociada             = kolla_db::quote($tabla_asociada);
            $tabla_asociada_codigo      = kolla_db::quote($tabla_asociada_codigo);
            $tabla_asociada_descripcion = kolla_db::quote($tabla_asociada_descripcion);
            $tabla_asociada_orden_campo = kolla_db::quote($tabla_asociada_orden_campo);
            $tabla_asociada_orden_tipo  = kolla_db::quote($tabla_asociada_orden_tipo);
            
            $sql = "INSERT INTO	sge_pregunta (nombre, componente_numero, unidad_gestion, descripcion_resumida, oculta, tabla_asociada, tabla_asociada_codigo, tabla_asociada_descripcion, tabla_asociada_orden_campo, tabla_asociada_orden_tipo, dependiente_cuadro)
                    VALUES 		({$nombre}, {$componente_numero}, {$unidad_gestion}, {$descripcion_resumida}, {$oculta}, {$tabla_asociada}, {$tabla_asociada_codigo}, {$tabla_asociada_descripcion}, {$tabla_asociada_orden_campo}, {$tabla_asociada_orden_tipo}, {$dependiente_cuadro})
                    ";
        }
		
        kolla_db::ejecutar($sql);
        return toba::db()->recuperar_secuencia('sge_pregunta_seq');
    }
    
    function insertar_pregunta_respuesta($respuesta, $pregunta, $orden)
    {
        $respuesta  = kolla_db::quote($respuesta);
        $pregunta   = kolla_db::quote($pregunta);
        $orden      = kolla_db::quote($orden);
        
        $sql = "INSERT INTO sge_pregunta_respuesta  (respuesta, pregunta, orden)
                VALUES                              ({$respuesta}, {$pregunta}, {$orden})
                ";
        
        kolla_db::ejecutar($sql);
    }
    
    function insertar_pregunta_cuadro($pregunta_encabezado, $pregunta_fila)
    {
        $pregunta_encabezado = kolla_db::quote($pregunta_encabezado);
        $pregunta_fila       = kolla_db::quote($pregunta_fila);
        
        $sql = "INSERT INTO sge_pregunta_cuadro (pregunta_encabezado, pregunta_fila)
                VALUES                          ({$pregunta_encabezado}, {$pregunta_fila})
                ";
        
        kolla_db::ejecutar($sql);
    }
        
    function actualizar_pregunta($pregunta, $nombre)
	{
        $nombre = kolla_db::quote($nombre);
        $pregunta = kolla_db::quote($pregunta);
        
		$sql = "UPDATE  sge_pregunta
                SET     nombre = $nombre
			    WHERE   pregunta = $pregunta";
        
		kolla_db::ejecutar($sql);
	}
    
    function eliminar_pregunta($pregunta)
	{
        $pregunta = kolla_db::quote($pregunta);
        
		$sql = "DELETE FROM sge_pregunta
                WHERE       pregunta = $pregunta";
        
		kolla_db::ejecutar($sql);
	}
    
    function eliminar_preguntas_bloque($encuesta, $bloque)
    {
        $encuesta = kolla_db::quote($encuesta);
        $bloque   = kolla_db::quote($bloque);
        
        $subconsulta = "(SELECT encuesta_definicion FROM sge_encuesta_definicion WHERE encuesta = $encuesta AND bloque = $bloque)";
        
        kolla_db::ejecutar("DELETE FROM sge_pregunta_dependencia_definicion
                            WHERE pregunta_dependencia IN (
                                SELECT pregunta_dependencia
                                FROM sge_pregunta_dependencia
                                WHERE encuesta_definicion IN $subconsulta
                            )");
                            
        kolla_db::ejecutar("DELETE FROM sge_pregunta_dependencia_definicion WHERE encuesta_definicion IN $subconsulta");
        kolla_db::ejecutar("DELETE FROM sge_pregunta_dependencia WHERE encuesta_definicion IN $subconsulta");
        kolla_db::ejecutar("DELETE FROM sge_encuesta_definicion WHERE encuesta = $encuesta AND bloque = $bloque");
    }
    
    static function actualizar_datos_encuesta_definicion($encuesta, $bloque, $pregunta, $orden, $obligatoria)
    {
        $encuesta    = kolla_db::quote($encuesta);
        $bloque      = kolla_db::quote($bloque);
        $pregunta    = kolla_db::quote($pregunta);
        $orden       = kolla_db::quote($orden);
        $obligatoria = kolla_db::quote($obligatoria);
        
        $sql = "UPDATE  sge_encuesta_definicion
                SET     orden = $orden,
                        obligatoria = $obligatoria
                WHERE   encuesta = $encuesta
                AND     bloque = $bloque
                AND     pregunta = $pregunta";

        kolla_db::ejecutar($sql);
    }
    
    function actualizar_orden_encuesta_definicion($encuesta_definicion, $orden)
    {
        $encuesta_definicion = kolla_db::quote($encuesta_definicion);
        $orden               = kolla_db::quote($orden);
        
        $sql = "UPDATE  sge_encuesta_definicion
                SET     orden = $orden
                WHERE   encuesta_definicion = $encuesta_definicion";

        kolla_db::ejecutar($sql);
    }

    static function eliminar_preguntas_fila_huerfanas($pregunta, $encuesta_definicion)
    {
        $preguntas_fila = toba::consulta_php('co_preguntas')->get_preguntas_fila_cuadro($pregunta);
        $cant_preguntas_fila = count($preguntas_fila);
        $array_encuesta_definicion_eliminar = array();

        for ($i = 0; $i < $cant_preguntas_fila; $i++) {

            //Elimino la encuesta definicion padre (pregunta encabezado) + 1 (primera pregunta fila) + i (fila actual)
            $encuesta_definicion_eliminar = $encuesta_definicion + 1 + $i;
            $array_encuesta_definicion_eliminar[] = $encuesta_definicion_eliminar;
        }

        $sql = "DELETE FROM sge_encuesta_definicion
                WHERE       encuesta_definicion IN (".implode(',', $array_encuesta_definicion_eliminar).")
                ";
        
        kolla_db::ejecutar($sql);
    }
    
}