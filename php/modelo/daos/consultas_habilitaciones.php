<?php

class consultas_habilitaciones
{
    /*
     * Retorna el listado de habilitaciones.
     */
    function get_habilitaciones_where($where=null)
    {
        $where = $where ? " WHERE $where " : '';
        
        $sql = "SELECT      habilitacion,
                            fecha_desde,
                            fecha_hasta,
                            paginado,
                            externa,
                            anonima,
                            estilo,
                            sistema,
                            password_se,
                            descripcion,
                            texto_preliminar,
                            archivada,
                            destacada,
                            descarga_pdf,
                            generar_cod_recuperacion,
                            imprimir_respuestas_completas,
                            mostrar_progreso,
                            publica,
                            unidad_gestion,
                            url_imagenes_base
                FROM        sge_habilitacion
                $where
                ORDER BY    fecha_desde DESC,
                            fecha_hasta DESC";
                
                return kolla_db::consultar($sql);
    }
    
    function get_habilitacion($habilitacion = null)
    {
        $clausulas = ['1=1'];

        if ($habilitacion) {
            $clausulas[] = 'habilitacion = '.kolla_db::quote($habilitacion);
        }

        $where = implode(' AND ', $clausulas);
        
        $sql = "
            SELECT
                sge_habilitacion.habilitacion,
                sge_habilitacion.fecha_desde,
                sge_habilitacion.fecha_hasta,
                sge_habilitacion.paginado,
                sge_habilitacion.externa,
                sge_habilitacion.anonima,
                sge_habilitacion.estilo,
                sge_habilitacion.sistema,
                sge_habilitacion.password_se,
                sge_habilitacion.descripcion,
                to_char(sge_habilitacion.fecha_desde, 'YYYY/MM/DD')
                    || '-'
                    || to_char(sge_habilitacion.fecha_hasta, 'YYYY/MM/DD')
                    || ' - '
                    || coalesce(sge_habilitacion.descripcion, '') AS descripcion_combo,
                sge_habilitacion.texto_preliminar,
                sge_habilitacion.archivada,
                sge_habilitacion.destacada,
                sge_habilitacion.descarga_pdf,
                sge_habilitacion.generar_cod_recuperacion,
                sge_habilitacion.imprimir_respuestas_completas,
                sge_habilitacion.mostrar_progreso,
                sge_habilitacion.publica,
                sge_habilitacion.unidad_gestion,
                sge_habilitacion.url_imagenes_base,
                sge_encuesta_estilo.descripcion as estilo_descripcion,
                sge_habilitacion.permite_respuesta_parcial
            FROM
                sge_habilitacion
				JOIN sge_encuesta_estilo ON sge_habilitacion.estilo = sge_encuesta_estilo.estilo
            WHERE
				$where
            ORDER BY
                sge_habilitacion.descripcion";
				
        return kolla_db::consultar($sql);
    }
    
    /*
     * Chequea si se trata de una habilitación anónima
     */
    function es_habilitacion_anonima($habilitacion)
    {
        $habilitacion = quote($habilitacion);
        
        $sql = "
            SELECT
                sge_habilitacion.habilitacion AS habilitacion,
                sge_habilitacion.anonima AS anonima
            FROM
                sge_habilitacion
            WHERE
                sge_habilitacion.habilitacion = $habilitacion";
        
        $res = kolla_db::consultar_fila($sql);
        
        return $res['anonima'];
    }
    
    /*
     *	Retorna los datos de una habilitaciï¿½n determinada que viene como parï¿½metro
     */
    function get_datos_habilitacion($filtro = null)
    {
        $where = '';
        
        if (isset($filtro)) {
            $where = 'WHERE sge_habilitacion.habilitacion = '.toba::db()->quote($filtro);
        }
        
        $sql = "SELECT	sge_habilitacion.*
				FROM 	sge_habilitacion
				$where
                ";
				
		return toba::db()->consultar($sql);
    }
    
    /**
     * Obtiene formularios de una habilitacion. Filtro['habilitacion] es obligatorio.
     * @param array $filtro
     * @return multitype:
     */
    function get_lista_formularios($filtro)
    {
        $where = 'habilitacion = '.kolla_db::quote($filtro['habilitacion']);
        
        if (isset($filtro['concepto'])) {
            $where .= ' AND c.concepto = '.kolla_db::quote($filtro['concepto']);
        }
        
        if (isset($filtro['grupo'])) {
            $where .= ' AND g.grupo = '.kolla_db::quote($filtro['grupo']);
        }
        
        $sql = "
            SELECT
                f.formulario_habilitado,
                f.nombre AS formulario_nombre,
                en.nombre AS nombre_encuesta,
                en.encuesta,
                c.descripcion AS concepto_descripcion,
                e.descripcion AS elemento_descripcion,
                e.elemento,
                d.orden,
                g.nombre || ' (' || COALESCE(c.descripcion, 'sin concepto') || ')' AS grupo_concepto_descripcion,
                g.grupo,
                c.concepto,
                f.nombre ||' - ' ||g.nombre || ' (' || COALESCE(c.descripcion, 'sin concepto') || ')' AS descripcion_completa
            FROM
                sge_encuesta_atributo en
				JOIN sge_formulario_habilitado_detalle d ON d.encuesta = en.encuesta
				JOIN sge_formulario_habilitado f ON d.formulario_habilitado = f.formulario_habilitado
				LEFT JOIN sge_elemento e ON  e.elemento = d.elemento
				LEFT JOIN sge_concepto c ON c.concepto = f.concepto
                JOIN sge_grupo_habilitado gh ON gh.formulario_habilitado = f.formulario_habilitado
                JOIN sge_grupo_definicion g ON g.grupo = gh.grupo
            WHERE
                $where
            ORDER BY
                d.formulario_habilitado";

        return kolla_db::consultar($sql);
    }
    
    /**
     * Versión simplificada del metodo get_lista_formularios
     * Se enfoca en los formularios habilitados y sus conceptos, pero no asi en sus elementos.
     * @param array $filtro
     * @return array
     */
    function get_lista_formularios_simplificado($filtro)
    {
        $where = 'habilitacion = '.kolla_db::quote($filtro['habilitacion']);
        
        if (isset($filtro['concepto'])) {
            $where .= ' AND c.concepto = '.kolla_db::quote($filtro['concepto']);
        }
        
        if (isset($filtro['grupo'])) {
            $where .= ' AND g.grupo = '.kolla_db::quote($filtro['grupo']);
        }
        
        $sql = "
            SELECT
                f.formulario_habilitado,
                f.nombre AS formulario_nombre,
                c.descripcion AS concepto_descripcion,
                g.nombre || ' (' || COALESCE(c.descripcion, 'sin concepto') || ')' AS grupo_concepto_descripcion,
                g.grupo,
                c.concepto,
                f.nombre ||' - ' ||g.nombre || ' (' || COALESCE(c.descripcion, 'sin concepto') || ')' AS descripcion_completa
            FROM
				sge_formulario_habilitado f	  
                LEFT JOIN sge_concepto c ON c.concepto = f.concepto
                JOIN sge_grupo_habilitado gh ON gh.formulario_habilitado = f.formulario_habilitado
                JOIN sge_grupo_definicion g ON g.grupo = gh.grupo
            WHERE
                $where";

        return kolla_db::consultar($sql);
    }
    
    /*
     * Retorna la lista de habilitaciones con encuestas asociadas (todas, no solo de las encuestas activas)
     */
    function get_habilitaciones_combo($where=null)
    {
        //VER PARA SINCRONIZAR CON EL GET_HABILITACIONES DE CONSULTAS_ENCUESTAS
        
        $where = isset($where) ? " AND $where" : '';
        
        $sql = "SELECT DISTINCT sge_habilitacion.habilitacion	AS habilitacion,
							sge_habilitacion.fecha_desde	AS fecha_desde,
							sge_habilitacion.fecha_hasta	AS fecha_hasta,
                            CASE WHEN fecha_hasta ISNULL
                            THEN
                                sge_habilitacion.descripcion ||' - Desde el '||
                                to_char(fecha_desde, '".kolla_sql::formato_fecha_visual."' )
                            ELSE
                                sge_habilitacion.descripcion ||' - '||
                                to_char(fecha_desde, '".kolla_sql::formato_fecha_visual."' ) ||' al '||
                                to_char(fecha_hasta, '".kolla_sql::formato_fecha_visual."' )
                            END AS descripcion,
                            sge_habilitacion.habilitacion ||' - '||
                            sge_habilitacion.descripcion ||' - Desde el '||
                                COALESCE(to_char(fecha_desde, '".kolla_sql::formato_fecha_visual."' ), '')  ||' al '||
                                COALESCE(to_char(fecha_hasta, '".kolla_sql::formato_fecha_visual."' ), '') || ' (' ||
                                sge_formulario_habilitado.nombre || ')' AS descripcion_completa,
                                    
                            '(id:' || sge_habilitacion.habilitacion || ') '
                                || sge_habilitacion.descripcion
                                ||' - Desde el '
                                || to_char(fecha_desde, '".kolla_sql::formato_fecha_visual."' )
                                ||' al '|| to_char(fecha_hasta, '".kolla_sql::formato_fecha_visual."' )
                                as descripcion_id,
                                    
                            CASE WHEN (sge_habilitacion.destacada = 'S')
		                        THEN
		                            'ï¿½ï¿½ï¿½ '
		                        ELSE ''
		                    END ||
                            CASE WHEN (sge_habilitacion.archivada = 'S')
		                        THEN
		                            '[Archivada] '
		                        ELSE ''
		                    END || sge_habilitacion.descripcion
                                ||' (id:' || sge_habilitacion.habilitacion || ') '
                                ||' - Desde el '
                                || to_char(fecha_desde, '".kolla_sql::formato_fecha_visual."' )
                                ||' al '|| to_char(fecha_hasta, '".kolla_sql::formato_fecha_visual."' )
                                as desc_id_rango,
                            sge_habilitacion.archivada,
                            sge_habilitacion.destacada
				FROM		sge_habilitacion INNER JOIN sge_formulario_habilitado ON (sge_habilitacion.habilitacion = sge_formulario_habilitado.habilitacion)
				WHERE		TRUE $where
				ORDER BY 	sge_habilitacion.destacada DESC,
				            sge_habilitacion.fecha_desde DESC,
				            sge_habilitacion.habilitacion DESC
				";
        
        return kolla_db::consultar($sql);
    }
    
    /*
     * Retorna la lista de las habilitaciones pertenecientes a la Unidad de Gestión dada
     */
    function get_habilitaciones_combo_por_ug($unidad_gestion)
    {
        $unidad_gestion = kolla_db::quote($unidad_gestion);
        $where = "sge_habilitacion.unidad_gestion = $unidad_gestion";
        
        return $this->get_habilitaciones_combo($where);
    }
    
    /*
     * Retorna la lista de las habilitaciones pertenecientes a la Unidad de Gestión dada y teniendo
     * en cuenta si se encuetra archivada la habilitacion.
     */
    function get_habilitaciones_combo_por_ug_y_archivada($unidad_gestion, $archivada=null)
    {
        $clausulas = [
            'sge_habilitacion.unidad_gestion = '.kolla_db::quote($unidad_gestion)
        ];
        
        if (isset($archivada)) {
            $clausulas[] = 'sge_habilitacion.archivada = '.($archivada ? "'S'" : "'N'");
        }
        
        $where = implode(' AND ', $clausulas);
        
        toba::logger()->error($clausulas);
        
        return $this->get_habilitaciones_combo($where);
    }
    
    function get_habilitaciones_combo_por_ug_publicas($unidad_gestion)
    {
        $unidad_gestion = kolla_db::quote($unidad_gestion);
        $where = "sge_habilitacion.unidad_gestion = $unidad_gestion";
        $where .= " AND sge_habilitacion.publica = 'S'";
        return $this->get_habilitaciones_combo($where);
    }
    
    function get_habilitaciones_combo_resultados_envio_emails($unidad_gestion)
    {
        $unidad_gestion = kolla_db::quote($unidad_gestion);
        $where = "sge_habilitacion.unidad_gestion = $unidad_gestion";
        $where .= "AND sge_habilitacion.archivada = 'N'";
        
        return $this->get_habilitaciones_combo($where);
    }
    
    /*
     * Retorna la lista de habilitaciones de acuerdo al formulario que recibe como parï¿½metro.
     */
    function get_habilitaciones_por_formulario($formulario)
    {
        $formulario = kolla_db::quote($formulario);
        
        $sql = "SELECT		sge_habilitacion.habilitacion,
							sge_habilitacion.fecha_desde,
							sge_habilitacion.fecha_hasta,
							(substr(fecha_desde::text,9,2)||'/'||substr(fecha_desde::text,6,2)||'/'||substr(fecha_desde::text,1,4)
							|| ' - ' || substr(fecha_hasta::text,9,2)||'/'||substr(fecha_hasta::text,6,2)||'/'||substr(fecha_hasta::text,1,4)) AS fechas
				FROM 		sge_habilitacion,
							sge_formulario_habilitado,
							sge_formulario_habilitado_detalle,
							sge_formulario_definicion
				WHERE		sge_formulario_definicion.formulario = $formulario
				AND			sge_formulario_definicion.encuesta = sge_formulario_habilitado_detalle.encuesta
				AND			sge_formulario_habilitado_detalle.formulario_habilitado = sge_formulario_habilitado.formulario_habilitado
				AND			sge_formulario_habilitado.habilitacion = sge_habilitacion.habilitacion
				ORDER BY 	sge_habilitacion.habilitacion
				";
        return kolla_db::consultar($sql);
    }
    
    
    function get_respuestas_registradas_habilitacion($habilitacion)
    {
        $habilitacion = kolla_db::quote($habilitacion);
        
        $sql = "SELECT      COUNT (srf.respondido_formulario) AS cantidad
                FROM        sge_respondido_formulario srf
                                INNER JOIN sge_formulario_habilitado sfh ON (srf.formulario_habilitado = sfh.formulario_habilitado)
                WHERE       sfh.habilitacion = $habilitacion
                GROUP BY    sfh.habilitacion;
				";
        
        $res = kolla_db::consultar_fila($sql);
        return isset($res['cantidad']) ? $res['cantidad'] : '0';
    }
    
    static function get_datos_habilitacion_x_form_hab($formulario_habilitado)
    {
        $formulario_habilitado = toba::db()->quote($formulario_habilitado);
        
        $sql = "
            SELECT
                h.*
            FROM
                sge_habilitacion h
                JOIN sge_formulario_habilitado fh ON fh.habilitacion = h.habilitacion
            WHERE
                fh.formulario_habilitado = $formulario_habilitado";
        
        return toba::db()->consultar_fila($sql);
    }
    
    static function get_datos_formulario_habilitado_publico($id_habilitacion, $id_formulario)
    {
        $id_habilitacion = kolla::db()->quote($id_habilitacion);
        $id_formulario = kolla::db()->quote($id_formulario);
        
        $sql = "
            SELECT
                eh.habilitacion,
                eh.fecha_desde,
                eh.fecha_hasta,
                eh.paginado,
                eh.externa,
                eh.anonima,
                eh.estilo,
                eh.mostrar_progreso,
                eh.sistema,
                eh.password_se,
                eh.url_imagenes_base,
                eh.generar_cod_recuperacion,
                eh.texto_preliminar,
                eh.imprimir_respuestas_completas,
                eh.publica,
                eh.comprobante,
                eh.limite_individual,
                eh.limite_global,
                sis.estado as estado_sistema,
                encu.encuestado as encuestado,
                sfh.formulario_habilitado,
                sfh.concepto,
                sfh.nombre,
                eh.permite_respuesta_parcial
            FROM
                sge_habilitacion AS eh
                JOIN sge_formulario_habilitado AS sfh ON sfh.habilitacion = eh.habilitacion
                LEFT JOIN sge_sistema_externo AS sis ON sis.sistema = eh.sistema
                LEFT JOIN sge_encuestado AS encu ON encu.usuario = sis.usuario
            WHERE
                    eh.habilitacion = $id_habilitacion
                AND sfh.formulario_habilitado = $id_formulario
                AND CURRENT_DATE BETWEEN eh.fecha_desde AND eh.fecha_hasta
                AND publica = 'S'";
        
        kolla::logger()->debug('Obtener formulario público');
        
        return kolla::db()->consultar_fila($sql);
    }
    
    static function get_resumen_estado_habilitacion($where)
    {
        $sql = "
            SELECT
                resumen_estado_habilitacion.*
            FROM
                resumen_estado_habilitacion
	        WHERE
                $where";

        return kolla_db::consultar($sql);
    }
    
    function tiene_concepto ($id_habilitacion)
    {
        $id_habilitacion = kolla::db()->quote($id_habilitacion);
        $sql = "select sfh.concepto
                from sge_habilitacion sh
                    inner join sge_formulario_habilitado sfh on (sh.habilitacion = sfh.habilitacion)
					inner join sge_concepto sc on sfh.concepto = sc.concepto
                where sh.habilitacion = $id_habilitacion;";
        $concepto = kolla::db()->consultar($sql);
        return (count($concepto) > 0 && $concepto[0] != 'null' && $concepto[0] != '');
    }
    
    function get_grupos_conceptos_por_habilitacion($habilitacion, $unidad_gestion)
    {
        $habilitacion = kolla_db::quote($habilitacion);
        $unidad_gestion = kolla_db::quote($unidad_gestion);
        
        $sql = "SELECT      fh.formulario_habilitado,
                            def.nombre || ' (' || COALESCE(c.descripcion, 'sin concepto') || ')' AS grupo_concepto_descripcion
                FROM        sge_grupo_definicion AS def
                                INNER JOIN sge_grupo_habilitado      AS g  ON def.grupo = g.grupo
                                INNER JOIN sge_formulario_habilitado AS fh ON g.formulario_habilitado = fh.formulario_habilitado
                                INNER JOIN sge_habilitacion          AS h  ON fh.habilitacion = h.habilitacion
                                LEFT OUTER JOIN sge_concepto         AS c  ON fh.concepto = c.concepto
                WHERE       h.habilitacion = $habilitacion
                AND         h.unidad_gestion = $unidad_gestion
                ORDER BY    grupo_concepto_descripcion
                ";
        
        return kolla_db::consultar($sql);
    }
    
    function get_conceptos_por_habilitacion($habilitacion, $unidad_gestion)
    {
        $habilitacion = kolla_db::quote($habilitacion);
        $unidad_gestion = kolla_db::quote($unidad_gestion);
        
        $sql = "SELECT      fh.formulario_habilitado,
                            c.descripcion AS grupo_concepto_descripcion,
                            c.concepto AS id_concepto
                FROM        sge_grupo_definicion AS def
                                INNER JOIN sge_grupo_habilitado      AS g  ON def.grupo = g.grupo
                                INNER JOIN sge_formulario_habilitado AS fh ON g.formulario_habilitado = fh.formulario_habilitado
                                INNER JOIN sge_habilitacion          AS h  ON fh.habilitacion = h.habilitacion
                                INNER JOIN sge_concepto              AS c  ON fh.concepto = c.concepto
                WHERE       h.habilitacion = $habilitacion
                AND         h.unidad_gestion = $unidad_gestion
                ORDER BY    grupo_concepto_descripcion
                ";
        
        return kolla_db::consultar($sql);
    }
    
    /**
     * Permite saber si una habilitacin alcanzo el limite de respuestas permitidas ya sea global o individual.
     * 
     * @param integer $id_habilitacion
     * @return boolean
     */
    function alcanzo_limites($id_habilitacion, $id_formulario = null)
    {
        $id_habilitacion = toba::db()->quote($id_habilitacion);

        $sql = "
            SELECT
                h.habilitacion,
                h.fecha_desde,
                h.fecha_hasta,
                h.anonima,
                h.publica,
                h.limite_individual,
                h.limite_global
            FROM
                sge_habilitacion AS h
            WHERE
                h.habilitacion = $id_habilitacion";
        
        $datos_hab = kolla_db::consultar_fila($sql);
        
        // Consulto solo si hay algun limite establecido
        if(isset($datos_hab['limite_global']) || (isset($datos_hab['limite_individual']) && $datos_hab['limite_individual'] == 'S')) {
        
            $where = isset($id_formulario) ? "fh.formulario_habilitado = $id_formulario" : "";

            $sql = "
                SELECT
                    h.habilitacion,
                    h.limite_global,
                    fh.formulario_habilitado AS formulario,
                    fh.limite_respuestas,
                    (SELECT
                        COUNT(*)
                     FROM
                        sge_respondido_formulario AS srf
                     WHERE
                        srf.formulario_habilitado = fh.formulario_habilitado) AS cant_individual
                FROM
                    sge_habilitacion AS h
                    JOIN sge_formulario_habilitado AS fh ON h.habilitacion = fh.habilitacion
                WHERE
                        h.habilitacion = $id_habilitacion
                    $where";
            
            $resp_form = kolla_db::consultar_fila($sql);
            
            $sql = "
                SELECT
                    h.habilitacion,
                    h.limite_global,
                    srf.terminado AS terminado,
                    COUNT(srf.respondido_formulario) AS cant_global
                FROM
                    sge_respondido_formulario srf
                    JOIN sge_formulario_habilitado AS fh on fh.formulario_habilitado = srf.formulario_habilitado
                    JOIN sge_habilitacion AS h ON h.habilitacion = fh.habilitacion
                WHERE
                    h.habilitacion = $id_habilitacion
                GROUP BY
                    h.habilitacion,srf.terminado";
            
            $cant_global = kolla_db::consultar_fila($sql);
            
            // La cantidad de respuestas totales registradas para la habilitacin debe ser
            // estrictamente menor al lmite definido en sge_habilitacion.limite_global si este existe
            if ((isset($datos_hab['limite_global']) && $cant_global['cant_global'] >= $datos_hab['limite_global']) ||
                // la cantidad de respuestas registradas para el formulario habilitado debe ser estrictamente menor al lmite definido en sge_formulario_habilitado.limite_respuestas si este existe
                // y sge_habilitacion.limite_individual = 'S'
                ($datos_hab['limite_individual'] == 'S' && isset($resp_form['limite_respuestas']) && $resp_form['cant_individual'] >= $resp_form['limite_respuestas'])) {
                    
                    //Si es Publica, no controla nada ms. Se alcanzaron los limites y listo
                    if($datos_hab['publica'] == "S"){
                        return true;
                    }
                    //CASOS:
                    // TERMINADO == null => Nunca contesto y se llego al limite sin la respuesta del usuario
                    // TERMINADO == N => Contesto, Guardo pero NO termino puede seguir
                    // TERMINADO == S => Contesto y termino
                    
                    //Si llego hasta aca es porque lo limites se alcanzaron, pero tengo que verificar que dentro de las respuestas No
                    // este la del propio usuario.
                    if (!isset($cant_global['terminado'])) {
                        return true;
                    }
                    
                    return false;
                    
                } else {
                    return false;
                }
        } else {
            return false;
        }
    }

    
}
?>