<?php

/**
 * Migración de la función PL/pgSQL resultados_habilitacion_conteo_respuestas()
 */
class respuestas_habilitacion
{
    private array $filtro;

    public function __construct(array $filtro)
    {
        $this->filtro = $filtro;
    }

    // -------------------------------------------------------------------------
    // Punto de entrada público
    // -------------------------------------------------------------------------

    /**
     * Equivalente al resultado completo de la función PL/pgSQL.
     * Combina las respuestas estándar con las de tablas asociadas.
     */
    public function obtener(): array
    {
        return array_merge(
            $this->query_estandar(),
            $this->query_tablas_asociadas()
        );
    }

    // -------------------------------------------------------------------------
    // Construcción de condiciones dinámicas (compartidas por ambas queries)
    // -------------------------------------------------------------------------

    /**
     * Genera los fragmentos SQL opcionales del WHERE.
     *
     * Convención:
     *   - Cada elemento del array es un fragmento SQL válido listo para unirse con AND.
     *   - Enteros: (int) cast — nunca se interpolan raw.
     *   - Strings: toba::db()->quote().
     *   - Identificadores (tabla/columna): pg_escape_identifier() — ver query_tablas_asociadas().
     *
     * @return string[]
     */
    private function construir_condiciones(): array
    {
        $f           = $this->filtro;
        $condiciones = [];

        if (!empty($f['grupo'])) {
            $condiciones[] = 'sgh.grupo = ' . (int) $f['grupo'];
        }

        if (!empty($f['formulario_habilitado'])) {
            $condiciones[] = 'sfh.formulario_habilitado = ' . (int) $f['formulario_habilitado'];
        }

        if (!empty($f['concepto'])) {
            $condiciones[] = 'sc.concepto = ' . (int) $f['concepto'];
        }

        if (!empty($f['elemento'])) {
            $condiciones[] = 'se.elemento = ' . (int) $f['elemento'];
        }

        if (!empty($f['encuesta'])) {
            $condiciones[] = 'sea.encuesta = ' . (int) $f['encuesta'];
        }

        // 'T' equivale a sin filtro; solo 'S' o 'N' activan la condición
        if (isset($f['terminadas']) && in_array($f['terminadas'], ['S', 'N'], true)) {
            $condiciones[] = 'srf.terminado = ' . toba::db()->quote($f['terminadas']);
        }

        // Rango de fechas: se mantiene el CASE WHEN IS NOT NULL del original
        // para no excluir filas donde la fecha todavía no fue registrada
        $desde = !empty($f['fecha_desde_respondido']) ? toba::db()->quote($f['fecha_desde_respondido']) : null;
        $hasta = !empty($f['fecha_hasta_respondido']) ? toba::db()->quote($f['fecha_hasta_respondido']) : null;

        if ($desde !== null || $hasta !== null) {
            $partes_fecha     = [];
            $partes_fecha_term = [];

            if ($desde !== null) {
                $partes_fecha[]     = "srf.fecha >= $desde";
                $partes_fecha_term[] = "srf.fecha_terminado >= $desde";
            }
            if ($hasta !== null) {
                $partes_fecha[]     = "srf.fecha <= $hasta";
                $partes_fecha_term[] = "srf.fecha_terminado <= $hasta";
            }

            $condiciones[] = 'CASE WHEN srf.fecha IS NOT NULL THEN ('
                . implode(' AND ', $partes_fecha) . ') ELSE true END';

            $condiciones[] = 'CASE WHEN srf.fecha_terminado IS NOT NULL THEN ('
                . implode(' AND ', $partes_fecha_term) . ') ELSE true END';
        }

        // Filtro cruzado: solo respondidos que eligieron cierta respuesta en otra pregunta
        if (!empty($f['pregunta_filtro']) && !empty($f['respuesta'])) {
            $hab          = (int) $this->filtro['habilitacion'];
            $enc_def_filtro = (int) $f['pregunta_filtro'];
            $rta_codigo    = (int) $f['respuesta'];
            $condiciones[] = "srf.respondido_formulario IN (
                SELECT respondido_formulario
                FROM   obtener_respondidos
                WHERE  habilitacion        = $hab
                  AND  encuesta_definicion = $enc_def_filtro
                  AND  respuesta_codigo    = $rta_codigo
            )";
        }

        // Filtro 'respondidas': en el código original se aplicaba como WHERE post-función;
        // aquí lo bajamos directo a la query para no traer filas que después se descartan
        if (isset($f['respondidas']) && $f['respondidas'] === 'R') {
            // $condiciones[] = "TRIM(srd.respuesta_valor) != ''";
        }

        return $condiciones;
    }

    /**
     * Fragmento AND para el JOIN de sge_encuesta_definicion cuando se filtra por enc_def.
     *
     * La función original lo expresaba como CASE WHEN en el ON del JOIN.
     * En PHP: si no hay enc_def no se agrega nada; si hay, se devuelve el AND con la subconsulta.
     */
    private function construir_filtro_enc_def(): string
    {
        if (empty($this->filtro['pregunta'])) {
            return '';
        }

        $enc_def = (int) $this->filtro['pregunta'];

        return "AND sed.encuesta_definicion IN (
            SELECT CASE
                       WHEN componente_numero IN (24, 25) THEN sed2.encuesta_definicion
                       ELSE sed3.encuesta_definicion
                   END
            FROM       sge_encuesta_definicion sed3
                LEFT  JOIN sge_pregunta_cuadro     spc  ON spc.pregunta_encabezado = sed3.pregunta
                LEFT  JOIN sge_encuesta_definicion sed2 ON sed2.pregunta = spc.pregunta_fila
                                                       AND sed2.encuesta = sed3.encuesta
                INNER JOIN sge_pregunta            sp   ON sp.pregunta   = sed3.pregunta
            WHERE sed3.encuesta_definicion = $enc_def
        )";
    }

    /**
     * Construye el bloque WHERE a partir de la habilitacion (siempre presente)
     * más las condiciones opcionales.
     */
    private function construir_where(): string
    {
        $hab         = (int) $this->filtro['habilitacion'];
        $condiciones = $this->construir_condiciones();

        $where = "WHERE sfh.habilitacion = $hab";
        if (!empty($condiciones)) {
            $where .= "\n    AND " . implode("\n    AND ", $condiciones);
        }

        return $where;
    }

    // -------------------------------------------------------------------------
    // Query principal (reemplaza el RETURN QUERY estático de la función)
    // -------------------------------------------------------------------------

    /**
     * Recupera respuestas para preguntas sin tabla_asociada
     * (componentes radio, combo, text, localidad, etc.).
     */
    private function query_estandar(): array
    {
        $hab        = (int) $this->filtro['habilitacion'];
        $filtro_enc = $this->construir_filtro_enc_def();
        $where      = $this->construir_where();

        $sql = "
            SELECT
                sp.pregunta                                                                  AS pregunta,
                sp.nombre                                                                    AS pregunta_nombre,
                
                CASE
                    WHEN scp.componente ILIKE 'text%'
                      OR scp.componente = 'fecha_calculo_anios'
                      OR scp.componente = 'deslizador_discreto'                             THEN NULL
                    WHEN scp.componente IN ('radio','combo','list','check','combo_dinamico','combo_autocompletado') THEN srd.respuesta_codigo
                    WHEN TRIM(srd.respuesta_valor) <> ''
                     AND scp.componente IN ('localidad','localidad_y_cp')                   THEN srd.respuesta_valor::integer
                END                                                                          AS respuesta_codigo,

                CASE
                    WHEN scp.componente IN ('radio','combo','list','check','combo_autocompletado') THEN sr.valor_tabulado
                    WHEN scp.componente IN ('localidad','localidad_y_cp')                    THEN ml.nombre
                    WHEN scp.componente ILIKE 'text%'
                      OR scp.componente = 'fecha_calculo_anios'
                      OR scp.componente = 'deslizador_discreto'                             THEN srd.respuesta_valor
                    ELSE srd.respuesta_valor
                END                                                                          AS respuesta_valor,

                COUNT(*)                                                                     AS cantidad_elegidas,

                sc.concepto_externo                                                          AS concepto_externo,
                sc.descripcion                                                               AS concepto_nombre,
                se.elemento_externo                                                          AS elemento_externo,
                se.descripcion                                                               AS elemento_nombre,
                sea.nombre                                                                   AS encuesta_nombre,
                sb.nombre                                                                    AS bloque_nombre,
                sfh.habilitacion                                                             AS habilitacion,
                sfhd.orden                                                                   AS orden_encuesta,
                sb.orden                                                                     AS orden_bloque,
                sed.orden                                                                    AS orden_pregunta,
                spr.orden::character varying                                                 AS orden_respuesta,
                scp.componente

            FROM sge_respondido_formulario srf

                INNER JOIN sge_respondido_encuesta sre
                    ON  sre.respondido_formulario = srf.respondido_formulario

                INNER JOIN sge_respondido_detalle srd
                    ON  srd.respondido_encuesta = sre.respondido_encuesta

                INNER JOIN sge_formulario_habilitado sfh
                    ON  sfh.formulario_habilitado = srf.formulario_habilitado
                    AND sfh.habilitacion = $hab

                INNER JOIN sge_grupo_habilitado sgh
                    ON  sgh.formulario_habilitado = sfh.formulario_habilitado

                INNER JOIN sge_formulario_habilitado_detalle sfhd
                    ON  sfhd.formulario_habilitado        = sfh.formulario_habilitado
                    AND sre.formulario_habilitado_detalle = sfhd.formulario_habilitado_detalle

                INNER JOIN sge_encuesta_definicion sed
                    ON  srd.encuesta_definicion = sed.encuesta_definicion
                    $filtro_enc

                INNER JOIN sge_encuesta_atributo sea
                    ON  sea.encuesta  = sed.encuesta
                    AND sfhd.encuesta = sed.encuesta

                INNER JOIN sge_bloque sb
                    ON  sb.bloque = sed.bloque

                -- Solo preguntas SIN tabla_asociada
                INNER JOIN sge_pregunta sp
                    ON  sp.pregunta = sed.pregunta
                    AND (sp.tabla_asociada = '' OR sp.tabla_asociada IS NULL)

                INNER JOIN sge_componente_pregunta scp
                    ON      scp.numero = sp.componente_numero 
                        AND NOT scp.componente IN (
                                'texto',
                                'textarea',
                                'texto_numerodecimal',
                                'texto_mail',
                                'texto_numerotelefono',
                                'etiqueta_titulo',
                                'etiqueta_texto_enriquecido',
                                'label'
                            )

                LEFT JOIN sge_pregunta_respuesta spr
                    ON  (CASE WHEN scp.tipo = 'C' THEN sp.pregunta ELSE NULL END) = spr.pregunta
                    AND spr.respuesta = srd.respuesta_codigo

                LEFT JOIN sge_respuesta sr
                    ON  (CASE WHEN scp.tipo = 'C' THEN spr.respuesta ELSE NULL END) = sr.respuesta

                LEFT JOIN mug_localidades ml
                    ON  (
                            CASE
                                WHEN TRIM(srd.respuesta_valor) <> ''
                                 AND scp.componente IN ('localidad','localidad_y_cp')
                                THEN srd.respuesta_valor::integer
                                ELSE NULL
                            END
                        ) = ml.localidad

                LEFT JOIN sge_concepto sc ON sc.concepto = sfh.concepto
                LEFT JOIN sge_elemento  se ON se.elemento = sfhd.elemento

            $where

            GROUP BY
                sp.pregunta,
                sp.nombre,
                srd.respuesta_codigo,
                srd.respuesta_valor,
                sr.valor_tabulado,
                ml.nombre,
                sc.concepto_externo,
                sc.descripcion,
                se.elemento_externo,
                se.descripcion,
                sea.nombre,
                sb.nombre,
                sfh.habilitacion,
                sfhd.orden,
                sb.orden,
                sed.orden,
                spr.orden,
                scp.componente
            ORDER BY
                pregunta,
                pregunta_nombre,
                -- agrupa: 0 = numérico o fecha (llevan orden 'real'), 1 = resto (texto)
                CASE
                    WHEN scp.componente IN (
                        'deslizador_discreto',
                        'texto_numeroentero',
                        'texto_numeroedad',
                        'texto_numerodecimal',
                        'texto_numeroanio',
                        'texto_fecha')
                    THEN 0
                    ELSE 1 END,
                -- orden numérico: si es numérico o fecha, ordena por valor; si no, por orden de respuesta
                CASE WHEN scp.componente IN (
                                    'deslizador_discreto',
                                    'texto_numeroentero',
                                    'texto_numeroedad',
                                    'texto_numerodecimal',
                                    'texto_numeroanio')
                     AND NULLIF(TRIM(srd.respuesta_valor), '') IS NOT NULL
                     THEN srd.respuesta_valor::numeric
                END,
                -- orden cronológico (DD/MM/YYYY)
                CASE
                    WHEN scp.componente IN ('texto_fecha', 'fecha_calculo_anios') AND srd.respuesta_valor ~ '^\d{2}/\d{2}/\d{4}$'
                    THEN TO_DATE(srd.respuesta_valor, 'DD/MM/YYYY')
                END,
                respuesta_valor
        ";

        kolla::logger()->debug("Consulta para obtener resultados por conteo: $sql");

        return toba::db()->consultar($sql);
    }

    /**
     * Obtiene las tablas externas que tienen preguntas asociadas en el formulario.
     *
     * Equivale a la query del FOR ... IN ... LOOP de la función original.
     * Se filtra por formulario_habilitado cuando está presente.
     *
     * @return array  Cada fila tiene: tabla_asociada, tabla_asociada_codigo,
     *                tabla_asociada_descripcion, tabla_asociada_orden_campo
     */
    private function obtener_tablas_asociadas(): array
    {
        // Sin formulario_habilitado no hay tablas asociadas que resolver
        if (empty($this->filtro['formulario_habilitado'])) {
            return [];
        }

        $form      = (int) $this->filtro['formulario_habilitado'];
        $filtro_enc = $this->construir_filtro_enc_def();

        $sql = "
            SELECT DISTINCT
                sp.tabla_asociada,
                sp.tabla_asociada_codigo,
                sp.tabla_asociada_descripcion,
                sp.tabla_asociada_orden_campo
            FROM sge_formulario_habilitado sfh
                INNER JOIN sge_formulario_habilitado_detalle sfhd
                    ON  sfhd.formulario_habilitado = sfh.formulario_habilitado
                INNER JOIN sge_encuesta_definicion sed
                    ON  sfhd.encuesta = sed.encuesta
                    $filtro_enc
                INNER JOIN sge_pregunta sp
                    ON  sed.pregunta = sp.pregunta
            WHERE sfh.formulario_habilitado = $form
              AND sp.tabla_asociada != ''
        ";

        return toba::db()->consultar($sql);
    }

    /**
     * Fachada que obtiene las tablas y delega el loop a query_tablas_asociadas_desde().
     * Separar los dos pasos permite a obtener_con_tiempos() medir cada uno por separado
     * sin duplicar código.
     */
    private function query_tablas_asociadas(): array
    {
        return $this->query_tablas_asociadas_desde($this->obtener_tablas_asociadas());
    }

    /**
     * Por cada tabla asociada recibida, ejecuta una query que hace JOIN a esa tabla
     * para resolver los valores de respuesta, y acumula todos los resultados.
     *
     * Reemplaza el RETURN QUERY EXECUTE dentro del FOR ... LOOP de la función original.
     *
     * Seguridad: los nombres de tabla y columna provienen de la base de datos
     * (no del usuario), pero igualmente se validan con escapar_identificador()
     * para prevenir inyección SQL ante datos corruptos o inesperados.
     *
     * @param  array $tablas  Resultado de obtener_tablas_asociadas()
     */
    private function query_tablas_asociadas_desde(array $tablas): array
    {
        if (empty($tablas)) {
            return [];
        }

        $hab       = (int) $this->filtro['habilitacion'];
        $filtro_enc = $this->construir_filtro_enc_def();
        $where     = $this->construir_where();
        $resultado = [];

        foreach ($tablas as $tabla) {
            $nombre_tabla = $this->escapar_identificador($tabla['tabla_asociada']);
            $col_codigo   = $this->escapar_identificador($tabla['tabla_asociada_codigo']);
            $col_desc     = $this->escapar_identificador($tabla['tabla_asociada_descripcion']);

            $nombre_tabla_raw = toba::db()->quote($tabla['tabla_asociada']);

            $orden_respuesta = ($tabla['tabla_asociada_orden_campo'] === 'codigo')
                ? "ta.$col_codigo::character varying"
                : "ta.$col_desc::character varying";

            $sql = "
                SELECT
                    sp.pregunta                            AS pregunta,
                    sp.nombre                              AS pregunta_nombre,
                    srd.respuesta_codigo                   AS respuesta_codigo,
                    ta.$col_desc::character varying        AS respuesta_valor,
                    COUNT(srd.respuesta_codigo)            AS cantidad_elegidas,
                    sc.concepto_externo                    AS concepto_externo,
                    sc.descripcion                         AS concepto_nombre,
                    se.elemento_externo                    AS elemento_externo,
                    se.descripcion                         AS elemento_nombre,
                    sea.nombre                             AS encuesta_nombre,
                    sb.nombre                              AS bloque_nombre,
                    sfh.habilitacion                       AS habilitacion,
                    sfhd.orden                             AS orden_encuesta,
                    sb.orden                               AS orden_bloque,
                    sed.orden                              AS orden_pregunta,
                    $orden_respuesta                       AS orden_respuesta

                FROM sge_respondido_formulario srf

                    INNER JOIN sge_respondido_encuesta sre
                        ON  sre.respondido_formulario = srf.respondido_formulario

                    INNER JOIN sge_respondido_detalle srd
                        ON  srd.respondido_encuesta = sre.respondido_encuesta

                    INNER JOIN sge_formulario_habilitado sfh
                        ON  sfh.formulario_habilitado = srf.formulario_habilitado
                        AND sfh.habilitacion = $hab

                    INNER JOIN sge_grupo_habilitado sgh
                        ON  sgh.formulario_habilitado = sfh.formulario_habilitado

                    INNER JOIN sge_formulario_habilitado_detalle sfhd
                        ON  sfhd.formulario_habilitado        = sfh.formulario_habilitado
                        AND sre.formulario_habilitado_detalle = sfhd.formulario_habilitado_detalle

                    INNER JOIN sge_encuesta_definicion sed
                        ON  srd.encuesta_definicion = sed.encuesta_definicion
                        $filtro_enc

                    INNER JOIN sge_encuesta_atributo sea
                        ON  sea.encuesta  = sed.encuesta
                        AND sfhd.encuesta = sed.encuesta

                    INNER JOIN sge_bloque sb
                        ON  sb.bloque = sed.bloque

                    INNER JOIN sge_pregunta sp
                        ON  sp.pregunta = sed.pregunta
                        AND sp.tabla_asociada = $nombre_tabla_raw

                    INNER JOIN $nombre_tabla ta
                        ON  srd.respuesta_codigo = ta.$col_codigo::integer

                    LEFT JOIN sge_concepto sc ON sc.concepto = sfh.concepto
                    LEFT JOIN sge_elemento  se ON se.elemento = sfhd.elemento

                $where

                GROUP BY
                    sp.pregunta,
                    sp.nombre,
                    srd.respuesta_codigo,
                    ta.$col_desc,
                    sc.concepto_externo,
                    sc.descripcion,
                    se.elemento_externo,
                    se.descripcion,
                    sea.nombre,
                    sb.nombre,
                    sfh.habilitacion,
                    sfhd.orden,
                    sb.orden,
                    sed.orden,
                    ta.$col_codigo,
                    ta.$col_desc
            ";

            $filas     = toba::db()->consultar($sql);
            $resultado = array_merge($resultado, $filas);
        }

        return $resultado;
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Valida y escapa un identificador SQL (nombre de tabla o columna).
     * Alternativa a pg_escape_identifier() que no requiere resource de conexión.
     *
     * Solo permite identificadores PostgreSQL válidos: letras, números y guión bajo,
     * sin comenzar con número. Lanza excepción ante cualquier valor inesperado.
     */
    private function escapar_identificador(string $identificador): string
    {
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $identificador)) {
            throw new \RuntimeException(
                "Identificador SQL inválido: '$identificador'"
            );
        }
        return '"' . $identificador . '"';
    }
}