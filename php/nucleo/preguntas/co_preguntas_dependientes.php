<?php

class co_preguntas_dependientes 
{

    static function get_dependencias_definicion_optimizado($encuesta)
    {
        $encuesta = toba::db()->quote($encuesta);
        
        $sql = "
            SELECT
                dep.pregunta_dependencia,
                dep.encuesta_definicion,
                def.dependencia_definicion,
                enc.encuesta,
                enc.bloque,
                b.nombre AS bloque_nombre,
                b.orden AS bloque_orden,
                enc.pregunta,
                p.nombre AS pregunta_nombre,
                c.componente,
                def.condicion,
                def.valor,
                def.accion,
                def.bloque AS bloque_accion,
                def.encuesta_definicion AS encuesta_definicion_accion, -- Es NULL para bloques dependientes
                -- def.pregunta AS pregunta_accion, -- Es NULL para bloques dependientes
                COALESCE(pc.pregunta_receptora, def.pregunta) AS pregunta_accion,
                CASE WHEN def.pregunta IS NULL
		            THEN false
		            ELSE enc.obligatoria = 'S'
                END AS obligatoria, 
                CASE WHEN def.pregunta IS NULL
                    THEN NULL
                    ELSE cdef.componente
                END AS componente_definicion -- Es NULL para bloques dependientes
            FROM
                sge_pregunta_dependencia_definicion AS def
                JOIN sge_pregunta_dependencia AS dep ON def.pregunta_dependencia = dep.pregunta_dependencia
                JOIN sge_encuesta_definicion AS enc ON
                        dep.encuesta_definicion = enc.encuesta_definicion
                    AND enc.encuesta = $encuesta
                -- Dependencias
                LEFT JOIN sge_bloque b ON enc.bloque = b.bloque
                LEFT JOIN sge_pregunta p ON enc.pregunta = p.pregunta
                LEFT JOIN sge_componente_pregunta AS c ON p.componente_numero = c.numero
                LEFT JOIN sge_pregunta_cascada pc ON pc.pregunta_disparadora = def.pregunta
                -- Definición
                LEFT JOIN sge_pregunta pdef ON def.pregunta = pdef.pregunta
	            LEFT JOIN sge_componente_pregunta AS cdef ON pdef.componente_numero = cdef.numero
            UNION ALL
            SELECT
                dep.pregunta_dependencia,
                dep.encuesta_definicion,
                def.dependencia_definicion,
                enc.encuesta, 
                enc.bloque,
                b.nombre AS bloque_nombre,
                b.orden AS bloque_orden,
                enc.pregunta, 
                p.nombre AS pregunta_nombre,
                c.componente,
                def.condicion, 
                def.valor, 
                def.accion,
                def.bloque AS bloque_accion, 
                enc.encuesta_definicion AS encuesta_definicion_accion,
                enc.pregunta AS pregunta_accion,
                -- NULL AS pregunta_accion_receptora,
                CASE WHEN enc.obligatoria = 'S'
                    THEN TRUE
                    ELSE FALSE
                END AS obligatoria,
                NULL AS componente_definicion
            FROM
                sge_pregunta_dependencia_definicion AS def
                JOIN sge_pregunta_dependencia AS dep ON def.pregunta_dependencia = dep.pregunta_dependencia
                JOIN sge_encuesta_definicion AS enc ON def.bloque = enc.bloque AND enc.encuesta = $encuesta
                JOIN sge_bloque b ON enc.bloque = b.bloque
                JOIN sge_pregunta p ON enc.pregunta = p.pregunta
                JOIN sge_componente_pregunta AS c ON p.componente_numero = c.numero
            WHERE
                def.pregunta ISNULL
            ORDER BY
                bloque_orden";

        return toba::db()->consultar($sql);
    }

    static function get_dependencias_definicion($pregunta_dependencia)
    {
        $pregunta_dependencia = kolla_db::quote($pregunta_dependencia);
        
        //SE SEPARA LA CONSULTA EN DOS PARTES PORQUE EL FILTRO DE PERFIL DE DATOS 
        //NO PUEDE MANEJAR CONSULTAS CON TABLAS REPETIDAS
        
        //SQL PARA PARTE 1 (PREGUNTA CON DEPENDIENTES)
        //SE AGREGA EL UNION PARA QUE LAS DEPENDENCIAS SE APLIQUEN TAMBIÉN A PREGUNTAS EN CASCADA
        $sql_1 = "
            SELECT
                dep.pregunta_dependencia,
                def.dependencia_definicion AS dependencia_definicion,
                enc.encuesta,
                enc.bloque,
                enc.pregunta,
                def.condicion,
                def.valor,
                def.accion,
                def.encuesta_definicion AS encuesta_definicion_accion,
                def.bloque AS bloque_accion,
                def.pregunta AS pregunta_accion
            FROM
                sge_pregunta_dependencia_definicion AS def
                JOIN sge_pregunta_dependencia AS dep ON def.pregunta_dependencia = dep.pregunta_dependencia AND dep.pregunta_dependencia = $pregunta_dependencia
                JOIN sge_encuesta_definicion AS enc ON dep.encuesta_definicion = enc.encuesta_definicion
                JOIN sge_bloque ON enc.bloque = sge_bloque.bloque
                JOIN sge_pregunta ON enc.pregunta = sge_pregunta.pregunta
            WHERE
                def.pregunta IS NOT NULL
            UNION    
            SELECT
                dep.pregunta_dependencia,
                def.dependencia_definicion AS dependencia_definicion, 
                enc.encuesta, 
                enc.bloque, 
                enc.pregunta, 
                def.condicion, 
                def.valor, 
                def.accion, 
                def.encuesta_definicion AS encuesta_definicion_accion,
                def.bloque AS bloque_accion, 
                spc.pregunta_receptora as pregunta_accion
            FROM
                sge_pregunta_dependencia_definicion AS def
                JOIN sge_pregunta_dependencia AS dep ON def.pregunta_dependencia = dep.pregunta_dependencia AND dep.pregunta_dependencia = $pregunta_dependencia
                JOIN sge_encuesta_definicion AS enc ON dep.encuesta_definicion = enc.encuesta_definicion
                JOIN sge_bloque ON enc.bloque = sge_bloque.bloque
                JOIN sge_pregunta ON enc.pregunta = sge_pregunta.pregunta
                JOIN sge_pregunta_cascada spc ON spc.pregunta_disparadora = def.pregunta
            WHERE
                def.pregunta IS NOT NULL
            ORDER BY
                pregunta_dependencia,
                dependencia_definicion";
        
        $res_sql_1 = kolla_db::consultar($sql_1);
        
        //SQL PARA PARTE 2 (PREGUNTAS DEPENDIENTES - ACCIONES)
        //SE AGREGA EL UNION PARA QUE LAS DEPENDENCIAS SE APLIQUEN TAMBIÉN A PREGUNTAS EN CASCADA
        $sql_2 = "
            SELECT
                dep.pregunta_dependencia, 
                def.dependencia_definicion AS dependencia_definicion, 
                def.condicion, 
                def.valor, 
                def.accion, 
                def.encuesta_definicion AS encuesta_definicion_accion, 
                def.bloque AS bloque_accion, 
                def.pregunta AS pregunta_accion,
                CASE WHEN enc_accion.obligatoria = 'S' THEN TRUE ELSE FALSE END AS obligatoria, 
                sge_componente_pregunta.componente AS componente
            FROM
                sge_pregunta_dependencia_definicion AS def
                JOIN sge_pregunta_dependencia AS dep ON def.pregunta_dependencia = dep.pregunta_dependencia AND dep.pregunta_dependencia = $pregunta_dependencia
                JOIN sge_encuesta_definicion AS enc_accion ON def.encuesta_definicion = enc_accion.encuesta_definicion
                JOIN sge_pregunta AS def_accion ON def.pregunta = def_accion.pregunta
                JOIN sge_componente_pregunta ON def_accion.componente_numero = sge_componente_pregunta.numero
            UNION
            SELECT
                dep.pregunta_dependencia, 
                def.dependencia_definicion AS dependencia_definicion, 
                def.condicion, 
                def.valor, 
                def.accion, 
                dependencia_calculada.encuesta_definicion AS encuesta_definicion_accion, 
                def.bloque AS bloque_accion, 
                spc.pregunta_receptora as pregunta_accion,
                CASE WHEN dependencia_calculada.obligatoria = 'S' THEN TRUE ELSE FALSE END AS obligatoria, 
                sge_componente_pregunta.componente AS componente
            FROM
                sge_pregunta_dependencia_definicion AS def
                JOIN sge_pregunta_cascada spc ON spc.pregunta_disparadora = def.pregunta
                JOIN sge_pregunta_dependencia AS dep ON def.pregunta_dependencia = dep.pregunta_dependencia AND dep.pregunta_dependencia = $pregunta_dependencia
                JOIN sge_encuesta_definicion AS dependencia_calculada ON 
                        spc.pregunta_receptora = dependencia_calculada.pregunta 
                    AND def.bloque = dependencia_calculada.bloque 
                    AND dependencia_calculada.orden = (SELECT orden FROM sge_encuesta_definicion dependencia_cargada WHERE dependencia_cargada.encuesta_definicion = def.encuesta_definicion)+1
                JOIN sge_pregunta AS def_accion ON spc.pregunta_receptora = def_accion.pregunta
                JOIN sge_componente_pregunta ON def_accion.componente_numero = sge_componente_pregunta.numero
            ORDER BY
                pregunta_dependencia,
                dependencia_definicion;";

        $res_sql_2 = kolla_db::consultar($sql_2);
        
        //SE REUNEN LOS RESULTADOS DE CADA CONSULTA POR REGISTRO
        $resultados = array();

        if (count($res_sql_2) > 0) {
            $cant_deps = count($res_sql_1);
            for ($i = 0; $i < $cant_deps; $i++) {
                array_push($resultados, array_merge($res_sql_1[$i], $res_sql_2[$i]));
            }
        }

        //POR ULTIMO SE UNE CON LO QUE ERA LA SEGUNDA PARTE DE LA CONSULTA ORIGINAL
        //SQL PARA PARTE 3 (PREGUNTAS BLOQUES DEPENDIENTES)
        $sql_3 = "
            SELECT
                dep.pregunta_dependencia, 
                def.dependencia_definicion AS dependencia_definicion, 
                enc.encuesta, 
                enc.bloque, 
                enc.pregunta, 
                def.condicion, 
                def.valor, 
                def.accion, 
                NULL AS encuesta_definicion_accion, 
                def.bloque AS bloque_accion, 
                NULL AS pregunta_accion, 
                FALSE AS obligatoria, 
                NULL AS componente
            FROM
                sge_pregunta_dependencia_definicion AS def
                JOIN sge_pregunta_dependencia AS dep ON def.pregunta_dependencia = dep.pregunta_dependencia AND dep.pregunta_dependencia = $pregunta_dependencia
                JOIN sge_encuesta_definicion AS enc ON dep.encuesta_definicion = enc.encuesta_definicion
            WHERE
                def.pregunta ISNULL
            ORDER BY
                pregunta_dependencia,
                dependencia_definicion";
        
        $res_sql_3 = kolla_db::consultar($sql_3);
        
        foreach ($res_sql_3 as $r) {
            array_push($resultados, $r);
        }
        
        //se explotan las dependencias sobre bloques para obtener una acción sobre cada pregunta del bloque
        $sql_4 = "
            SELECT
                dep.pregunta_dependencia, 
                def.dependencia_definicion AS dependencia_definicion, 
                enc.encuesta, 
                enc.bloque, 
                enc.pregunta, 
                def.condicion, 
                def.valor, 
                def.accion, 
                enc.encuesta_definicion AS encuesta_definicion_accion,
                def.bloque AS bloque_accion, 
                enc.pregunta AS pregunta_accion,
                CASE WHEN enc.obligatoria = 'S' THEN TRUE ELSE FALSE END AS obligatoria,
                scp.componente AS componente
            FROM
                sge_pregunta_dependencia_definicion AS def
                JOIN sge_pregunta_dependencia AS dep ON def.pregunta_dependencia = dep.pregunta_dependencia AND dep.pregunta_dependencia = $pregunta_dependencia
                JOIN sge_encuesta_definicion AS enc ON def.bloque = enc.bloque
                JOIN sge_bloque sb ON enc.bloque = sb.bloque
                JOIN sge_pregunta sp ON enc.pregunta = sp.pregunta
                JOIN sge_componente_pregunta scp ON sp.componente_numero = scp.numero
            WHERE
                def.pregunta ISNULL
            ORDER BY
                pregunta_dependencia,
                dependencia_definicion";
        
        $res_sql_4 = kolla_db::consultar($sql_4);
        
        foreach ($res_sql_4 as $r) {
            array_push($resultados, $r);
        }

        return $resultados;
    }

    /*
    static function get_dependencias_definicion_optimizado($pregunta_dependencia)
    {
        $pregunta_dependencia = kolla_db::quote($pregunta_dependencia);

        $sql = "
            SELECT
                dep.pregunta_dependencia,
                def.dependencia_definicion,
                enc.encuesta,
                enc.bloque,
                enc.pregunta,
                def.condicion,
                def.valor,
                def.accion,
                COALESCE(enc_accion.encuesta_definicion, enc.encuesta_definicion) AS encuesta_definicion_accion,
                def.bloque AS bloque_accion,
                COALESCE(spc.pregunta_receptora, def.pregunta, enc.pregunta) AS pregunta_accion,
                CASE WHEN COALESCE(enc_accion.obligatoria, enc.obligatoria) = 'S' THEN TRUE ELSE FALSE END AS obligatoria,
                scp.componente
            FROM sge_pregunta_dependencia_definicion def
            JOIN sge_pregunta_dependencia dep 
                ON def.pregunta_dependencia = dep.pregunta_dependencia
            AND dep.pregunta_dependencia = $pregunta_dependencia
            LEFT JOIN sge_pregunta_cascada spc 
                ON spc.pregunta_disparadora = def.pregunta
            LEFT JOIN sge_encuesta_definicion enc_accion 
                ON def.encuesta_definicion = enc_accion.encuesta_definicion
            JOIN sge_encuesta_definicion enc 
                ON dep.encuesta_definicion = enc.encuesta_definicion
            LEFT JOIN sge_pregunta def_accion 
                ON COALESCE(spc.pregunta_receptora, def.pregunta, enc.pregunta) = def_accion.pregunta
            LEFT JOIN sge_componente_pregunta scp 
                ON def_accion.componente_numero = scp.numero
            ORDER BY dep.pregunta_dependencia, def.dependencia_definicion
        ";

        return kolla_db::consultar($sql);
    }
    */
    
    static function get_dependencias($encuesta)
    {
        $encuesta = kolla_db::quote($encuesta);
        
        $sql = "
            SELECT
                dep.pregunta_dependencia,
                dep.encuesta_definicion,
                enc.encuesta,
                enc.bloque,
                enc.pregunta,
                sge_componente_pregunta.componente,
                CONCAT(
                    sge_bloque.orden, 
                    '- ',
                    CASE WHEN sge_bloque.nombre = '[]'
                        THEN '<bloque sin nombre>'
                        ELSE truncate_string(sge_bloque.nombre, 100)
                    END) AS nombre_bloque,
                COALESCE((sp2.nombre||' - '||sge_pregunta.nombre), sge_pregunta.nombre) AS nombre_pregunta
            FROM
                sge_pregunta_dependencia AS dep
                JOIN sge_encuesta_definicion AS enc ON dep.encuesta_definicion = enc.encuesta_definicion
                JOIN sge_bloque ON enc.bloque = sge_bloque.bloque
                JOIN sge_pregunta ON enc.pregunta = sge_pregunta.pregunta
                JOIN sge_componente_pregunta ON sge_pregunta.componente_numero = sge_componente_pregunta.numero
                LEFT JOIN sge_pregunta_cuadro ON sge_pregunta_cuadro.pregunta_fila = sge_pregunta.pregunta 
                LEFT JOIN sge_pregunta sp2 ON sge_pregunta_cuadro.pregunta_encabezado = sp2.pregunta
            WHERE
                encuesta = $encuesta";

        return kolla_db::consultar($sql);
    }
    
    function get_pregunta($componente)
    {
        switch ($componente) :
            case 'combo':
            case 'localidad':
            case 'localidad_y_cp':
            case 'combo_dinamico':
            case 'combo_autocompletado':
                $pregunta = new pregunta_opciones();
                break;
            case 'cuadro_simple':
            case 'radio':
                $pregunta = new pregunta_radio();
                break;
            case 'cuadro_multiple':
            case 'list':
                $pregunta = new pregunta_opciones_lista();
                break;
            case 'texto_numeroentero':
            case 'texto_numerodecimal':
            case 'texto_numeroedad':
            case 'texto_numeroanio':
            case 'deslizador_discreto':
                $pregunta = new pregunta_numero();
                break;
            case 'check' :
                $pregunta = new pregunta_booleano();
                break;
            case 'texto_fecha':
            case 'fecha_calculo_anios':
                $pregunta = new pregunta_fecha();
                break;
            case 'texto':
            case 'textarea':
                $pregunta = new pregunta_cadena();
                break;
        endswitch;
        
        return $pregunta;
    }
    
    function get_condiciones($componente)
    {
        $pregunta = $this->get_pregunta($componente);
        return $pregunta->get_condiciones_combo();
    }
    
    function get_acciones()
    {
        return [
            [
                'accion' => 'mostrar',
                'etiqueta' => 'mostrar'
            ],
            [
                'accion' => 'ocultar',
                'etiqueta' => 'ocultar'
            ],
            [
                'accion' => 'habilitar',
                'etiqueta' => 'habilitar'
            ],
            [
                'accion' => 'deshabilitar',
                'etiqueta' => 'deshabilitar'
            ],
        ];
    }
    
    function get_bloques_dependientes($encuesta, $orden, $max_long_nombre = null)
    {
        $encuesta = kolla_db::quote($encuesta);
        $orden    = kolla_db::quote($orden);
        $max_long_nombre = isset($max_long_nombre)? $max_long_nombre: 'null';
        
        $sql = "SELECT      sge_bloque.*,
                            CONCAT(sge_bloque.orden,'- ',CASE WHEN sge_bloque.nombre = '[]' THEN '<bloque sin nombre>' ELSE sge_bloque.nombre END) as nombre_bloque
                FROM        sge_bloque
                            JOIN sge_encuesta_definicion ON (sge_encuesta_definicion.bloque = sge_bloque.bloque AND
                                                             sge_encuesta_definicion.encuesta = $encuesta)
                WHERE       sge_bloque.orden >= $orden
                ORDER BY    sge_bloque.orden ASC";

        return kolla_db::consultar($sql);
    }
    
    /*
     * Dado el id de encuesta definicion retorna true en caso de que la pregunta haya sido
     * definida desde la operación de Preguntas Dependientes, y false en caso contrario.
     * Es decir, que retornará verdadero tanto si corresponde a la pregunta disparadora asi
     * como también si se corresponde con alguna de todas las dependencias que la misma
     * pueda tener definidas.
     */
    function es_pregunta_dependiente($encuesta_definicion)
    {
        $encuesta_definicion = kolla_db::quote($encuesta_definicion);
        
        $sql_pregunta = "   SELECT  COUNT(sge_pregunta_dependencia_definicion.dependencia_definicion) AS cant
                            FROM    sge_pregunta_dependencia_definicion
                            WHERE   sge_pregunta_dependencia_definicion.encuesta_definicion = $encuesta_definicion";
        
        $pregunta = kolla_db::consultar_fila($sql_pregunta);
        
        if ($pregunta['cant'] > 0) {
            return true;
        }
        
        $sql_dependencias = "   SELECT  COUNT(sge_pregunta_dependencia.pregunta_dependencia) AS cant
                                FROM    sge_pregunta_dependencia
                                WHERE   sge_pregunta_dependencia.encuesta_definicion = $encuesta_definicion";
        
        $dependencias = kolla_db::consultar_fila($sql_dependencias);
        
        if ($dependencias['cant'] > 0) {
            return true;
        }
        
        return false;
    }
    
    /**
     * Devuelve true/false en el caso de que el valor se esté utilizando en una pregunta dependiente.
     * @param varchar $valor
     * @return boolean
     */
    function existe_valor_dependiente($pregunta, $valor)
    {
        $valor    = toba::db()->quote($valor);
        $pregunta = toba::db()->quote($pregunta);
        
        $sql = "SELECT EXISTS(SELECT    1
                              FROM      sge_pregunta_dependencia_definicion
                                        JOIN sge_pregunta_dependencia ON sge_pregunta_dependencia.pregunta_dependencia = sge_pregunta_dependencia_definicion.pregunta_dependencia
                                        JOIN sge_encuesta_definicion ON sge_encuesta_definicion.encuesta_definicion = sge_pregunta_dependencia.encuesta_definicion
                              WHERE         sge_encuesta_definicion.pregunta = $pregunta
                                        AND valor = $valor) AS existe";
        
        $res = toba::db()->consultar_fila($sql);

        return $res['existe'];
    }
    
    function get_datos_encuesta_definicion_pregunta($encuesta, $bloque, $pregunta)
    {
        $encuesta = kolla_db::quote($encuesta);
        $bloque   = kolla_db::quote($bloque);
        $pregunta = kolla_db::quote($pregunta);
        
        $sql = "SELECT	sge_encuesta_definicion.encuesta_definicion,
                        sge_componente_pregunta.componente
                FROM    sge_encuesta_definicion
                            JOIN sge_pregunta ON (sge_encuesta_definicion.pregunta = sge_pregunta.pregunta)
                            JOIN sge_componente_pregunta ON (sge_componente_pregunta.numero = sge_pregunta.componente_numero)
                WHERE   sge_encuesta_definicion.encuesta = $encuesta
                AND     sge_encuesta_definicion.bloque = $bloque
                AND     sge_encuesta_definicion.pregunta = $pregunta
                ";
        
        return kolla_db::consultar_fila($sql);
    }

    function get_preguntas_dependientes($encuesta_definicion)
    {
        $encuesta_definicion = kolla_db::quote($encuesta_definicion);
        
        $sql = "SELECT  sge_pregunta_dependencia_definicion.bloque,
                        sge_pregunta_dependencia_definicion.pregunta,
                        sge_pregunta_dependencia_definicion.condicion,
                        sge_pregunta_dependencia_definicion.valor,
                        sge_pregunta_dependencia_definicion.accion
                FROM    sge_pregunta_dependencia
                            JOIN sge_pregunta_dependencia_definicion ON sge_pregunta_dependencia.pregunta_dependencia = sge_pregunta_dependencia_definicion.pregunta_dependencia
                WHERE   sge_pregunta_dependencia.encuesta_definicion = $encuesta_definicion";
        
        return kolla_db::consultar($sql);
    }

    function get_secuencia_pregunta_dependencias()
    {
        return toba::db()->recuperar_secuencia('sge_pregunta_dependencia_seq');
    }
    
}
