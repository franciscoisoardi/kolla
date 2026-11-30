<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class Issue50808 extends AbstractMigration
{
    public function up()
    {
        $sql = "CREATE EXTENSION IF NOT EXISTS tablefunc;";

        $this->execute($sql);
        
        $sql = <<<'SQL'
                    CREATE OR REPLACE FUNCTION recuperar_respuesta_ta(p_tabla character varying, p_id_columna character varying, p_desc_columna character varying, p_id_valor anyelement) returns character varying
                        language plpgsql
                    as
                    $$
                    DECLARE
                        result varchar;
                        sql_query varchar;
                    BEGIN
                        -- construir la query dinamica
                        sql_query := format(
                            'SELECT %I FROM %I WHERE %I = $1 LIMIT 1',
                            p_desc_columna, p_tabla, p_id_columna
                        );
                                
                        -- ejecutar la query pasando el valor del id
                        EXECUTE sql_query INTO result USING p_id_valor;
                            
                        RETURN result;
                    END;
                    $$;;
            SQL;
        $this->execute($sql);
        
        $sql = <<<'SQL'
                    CREATE OR REPLACE FUNCTION encabezado_rtasycodigos_con_parametros(formulario_id integer, lista_preguntas integer[] DEFAULT NULL::integer[]) returns text
                        language plpgsql
                    as
                    $$
                    DECLARE
                        col_list text;
                    BEGIN
                        SELECT
                                string_agg(format('"%s" text', codigo_columna), '    , ') as codigos
                        INTO col_list
                        FROM (
                            --Columnas para valores de respuestas
                            SELECT DISTINCT
                                vr.codigo_columna,
                                vr.texto_completo_columna as nombre_columna
                            FROM vista_de_respuestas vr
                            WHERE formulario_habilitado = formulario_id
                                AND CASE WHEN lista_preguntas is not null THEN (vr.encuesta_definicion = ANY(lista_preguntas)) ELSE true END
                            UNION ALL
                            --Columnas para codigos de respuestas
                            SELECT DISTINCT
                                vr.codigo_columna || '_cod' as codigo_columna,
                                vr.texto_completo_columna as nombre_columna
                            FROM vista_de_respuestas vr
                            WHERE formulario_habilitado = formulario_id AND vr.numero in (2,3,4,5,9,17,18,19)
                                AND CASE WHEN lista_preguntas is not null THEN (vr.encuesta_definicion = ANY(lista_preguntas)) ELSE true END
                            ORDER BY 1
                        ) sub;
                        RETURN 'id_form_respondido int,' || col_list;
                    END;
                    $$;
            SQL;
        $this->execute($sql);
        
        //Ajuste ya que CREATE OR REPLACE VIEW no funcionaba en versiones 14.20
        $this->execute('DROP VIEW IF EXISTS vista_de_respuestas ');
        
        $sql = <<<'SQL'
                    CREATE OR REPLACE VIEW vista_de_respuestas
                        (respondido_formulario, formulario_habilitado, encuesta, elemento, orden_encuesta, orden_bloque,
                         orden_pregunta, formulario_habilitado_detalle, encuesta_definicion, respuesta_codigo, respuesta_valor,
                         numero, codigo_columna, texto_resumido_columna, texto_completo_columna, ingreso, fecha, fecha_terminado,
                         moderada, terminado) AS
            SELECT re.respondido_formulario,
                   fhd.formulario_habilitado,
                   fhd.encuesta,
                   fhd.elemento,
                   fhd.orden AS orden_encuesta,
                   sb.orden  AS orden_bloque,
                   ed.orden  AS orden_pregunta,
                   fhd.formulario_habilitado_detalle,
                   rd.encuesta_definicion,
                   rd.respuesta_codigo,
                   rd.respuesta_valor,
                   cp.numero,
                   (((((to_char(fhd.orden, 'FM00'::text) || '_'::text) ||
                       (to_char(sb.orden::double precision, 'FM00'::text) || '_'::text)) ||
                      (to_char(ed.orden::double precision, 'FM000'::text) || '_'::text)) || ed.encuesta_definicion) ||
                    CASE
                        WHEN fhd.elemento IS NOT NULL THEN '_'::text || fhd.elemento
                        ELSE ''::text
                        END) ||
                   CASE
                       WHEN p.componente_numero = ANY (ARRAY [4, 5]) THEN '_'::text || rd.respuesta_codigo
                       ELSE ''::text
                       END   AS codigo_columna,
                   ((
                        CASE
                            WHEN fhd.elemento IS NOT NULL THEN e.descripcion || ': '::text
                            ELSE ''::text
                            END ||
                        CASE
                            WHEN pcuadro.pregunta_encabezado IS NOT NULL THEN (((SELECT pce.descripcion_resumida
                                                                                 FROM sge_pregunta pce
                                                                                 WHERE pce.pregunta = pcuadro.pregunta_encabezado))::text) ||
                                                                              ' - '::text
                            ELSE ''::text
                            END) || p.descripcion_resumida::text) ||
                   CASE
                       WHEN (p.componente_numero = ANY (ARRAY [4, 5])) AND p.tabla_asociada IS NOT NULL AND
                            p.tabla_asociada::text <> ''::text THEN ' - '::text || recuperar_respuesta_ta(p.tabla_asociada,
                                                                                                                p.tabla_asociada_codigo,
                                                                                                                p.tabla_asociada_descripcion,
                                                                                                                rd.respuesta_codigo)::text
                       WHEN (p.componente_numero = ANY (ARRAY [4, 5])) AND
                            (p.tabla_asociada IS NULL OR p.tabla_asociada::text = ''::text) THEN ' - '::text ||
                                                                                                 (((SELECT sge_respuesta.valor_tabulado
                                                                                                    FROM sge_respuesta
                                                                                                    WHERE sge_respuesta.respuesta = rd.respuesta_codigo))::text)
                       ELSE ''::text
                       END   AS texto_resumido_columna,
                   ((
                        CASE
                            WHEN fhd.elemento IS NOT NULL THEN e.descripcion || ': '::text
                            ELSE ''::text
                            END ||
                        CASE
                            WHEN pcuadro.pregunta_encabezado IS NOT NULL THEN (((SELECT pce.nombre
                                                                                 FROM sge_pregunta pce
                                                                                 WHERE pce.pregunta = pcuadro.pregunta_encabezado))::text) ||
                                                                              ' - '::text
                            ELSE ''::text
                            END) || p.nombre::text) ||
                   CASE
                       WHEN (p.componente_numero = ANY (ARRAY [4, 5])) AND p.tabla_asociada IS NOT NULL AND
                            p.tabla_asociada::text <> ''::text THEN ' - '::text || recuperar_respuesta_ta(p.tabla_asociada,
                                                                                                                p.tabla_asociada_codigo,
                                                                                                                p.tabla_asociada_descripcion,
                                                                                                                rd.respuesta_codigo)::text
                       WHEN (p.componente_numero = ANY (ARRAY [4, 5])) AND
                            (p.tabla_asociada IS NULL OR p.tabla_asociada::text = ''::text) THEN ' - '::text ||
                                                                                                 (((SELECT sge_respuesta.valor_tabulado
                                                                                                    FROM sge_respuesta
                                                                                                    WHERE sge_respuesta.respuesta = rd.respuesta_codigo))::text)
                       ELSE ''::text
                       END   AS texto_completo_columna,
                   rf.ingreso,
                   rf.fecha,
                   rf.fecha_terminado,
                   rd.moderada,
                   rf.terminado
            FROM sge_formulario_habilitado_detalle fhd
                     LEFT JOIN sge_elemento e ON fhd.elemento = e.elemento,
                 sge_respondido_detalle rd,
                 sge_respondido_encuesta re,
                 sge_respondido_formulario rf,
                 sge_encuesta_definicion ed,
                 sge_encuesta_atributo ea,
                 sge_bloque sb,
                 sge_pregunta p
                     LEFT JOIN sge_pregunta_cuadro pcuadro ON pcuadro.pregunta_fila = p.pregunta,
                 sge_componente_pregunta cp
            WHERE rf.respondido_formulario = re.respondido_formulario
              AND re.respondido_encuesta = rd.respondido_encuesta
              AND re.formulario_habilitado_detalle = fhd.formulario_habilitado_detalle
              AND ed.encuesta_definicion = rd.encuesta_definicion
              AND ed.encuesta = ea.encuesta
              AND ed.bloque = sb.bloque
              AND p.pregunta = ed.pregunta
              AND p.componente_numero = cp.numero
            ORDER BY re.respondido_formulario, fhd.orden, sb.orden, ed.orden, codigo_columna
            SQL;
        
        $this->execute($sql);
        
        $sql = <<<'SQL'
            CREATE OR REPLACE FUNCTION rtasycodigos_crosstable_con_parametros(formulario_id integer, lista_preguntas integer[] DEFAULT NULL::integer[]) returns SETOF record
                LANGUAGE plpgsql
            AS
            $$
            DECLARE
                col_list text;
                sql text;
            BEGIN
                -- 1. Armar lista de columnas dinamicamente
                SELECT string_agg(format('"%s" text', codigo_columna), '    , ')
                INTO col_list
                FROM (
                    --Columnas para valores de respuestas
                    SELECT DISTINCT
                        vr.codigo_columna,
                        vr.texto_completo_columna as nombre_columna
                    FROM vista_de_respuestas vr
                    WHERE formulario_habilitado = formulario_id
                        AND CASE WHEN lista_preguntas is not null THEN (vr.encuesta_definicion = ANY(lista_preguntas)) ELSE true END
                    UNION ALL
                    --Columnas para codigos de respuestas
                    SELECT DISTINCT
                        vr.codigo_columna || '_cod' as codigo_columna,
                        vr.texto_completo_columna as nombre_columna
                    FROM vista_de_respuestas vr
                    WHERE formulario_habilitado = formulario_id AND vr.numero in (2,3,4,5,9,17,18,19)
                        AND CASE WHEN lista_preguntas is not null THEN (vr.encuesta_definicion = ANY(lista_preguntas)) ELSE true END
                    ORDER BY 1
                ) sub;
                        
                -- 2. Construir SQL dinamico con crosstab
                --El primer parametro tiene dos select que generan las etiquetas de las columnas
                -- y dos select que generan los valores y los codigos de pregunta y lo une con los codigos de las respuestas
                --El segundo parametro tiene dos select que generan la lista de columnas: las de valores y las de codigos de respuesta
                --Luego se listan los parametros que el format prepara:
                -- el codigo de formulario para los where, la lista de preguntas si se filtra y la lista de columnas para el arreglo de resultados
                sql := format(
                    $f$
                    SELECT *
                    FROM crosstab(
                        $ct$
                        SELECT
                            -1 AS id_formulario,
                            vr.codigo_columna,
                            vr.texto_completo_columna
                        FROM vista_de_respuestas vr
                            JOIN sge_encuesta_definicion sed ON sed.encuesta_definicion = vr.encuesta_definicion
                            JOIN sge_pregunta sp ON sp.pregunta = sed.pregunta
                        WHERE formulario_habilitado = %s
                            AND CASE WHEN %L is not null THEN (vr.encuesta_definicion = ANY(%L::int[])) ELSE true END
                        UNION ALL
                        SELECT
                            -1 AS id_formulario,
                            (vr.codigo_columna || '_cod') as codigo_columna,
                            'Codigo - ' || vr.texto_completo_columna
                        FROM vista_de_respuestas vr
                        WHERE formulario_habilitado = %s AND vr.numero in (2,3,4,5,9,17,18,19)
                            AND CASE WHEN %L is not null THEN (vr.encuesta_definicion = ANY(%L::int[])) ELSE true END
                        UNION ALL
                        SELECT
                            vr.respondido_formulario AS id_formulario,
                            vr.codigo_columna,
                            CASE
                                WHEN vr.numero in (9,18) THEN (select ml.nombre from mug_localidades ml where ml.localidad = vr.respuesta_valor::int)
                                WHEN (sp.tabla_asociada IS NOT NULL AND sp.tabla_asociada != '')
                                    THEN recuperar_respuesta_ta(sp.tabla_asociada, sp.tabla_asociada_codigo, sp.tabla_asociada_descripcion, vr.respuesta_codigo)
                                WHEN vr.respuesta_codigo IS NULL THEN vr.respuesta_valor
                                ELSE (SELECT sr.valor_tabulado
                                      FROM sge_respuesta sr
                                      WHERE sr.respuesta = vr.respuesta_codigo)
                            END AS respuesta
                        FROM vista_de_respuestas vr
                            JOIN sge_encuesta_definicion sed ON sed.encuesta_definicion = vr.encuesta_definicion
                            JOIN sge_pregunta sp ON sp.pregunta = sed.pregunta
                        WHERE formulario_habilitado = %s
                            AND CASE WHEN %L is not null THEN (vr.encuesta_definicion = ANY(%L::int[])) ELSE true END
                        UNION ALL
                        SELECT
                            vr.respondido_formulario AS id_formulario,
                            (vr.codigo_columna || '_cod') as codigo_columna,
                            CASE
                                WHEN vr.numero in (9,18) THEN vr.respuesta_valor::varchar
                                ELSE vr.respuesta_codigo::varchar
                                END as codigo_respuesta
                        FROM vista_de_respuestas vr
                        WHERE formulario_habilitado = %s AND vr.numero in (2,3,4,5,9,17,18,19)
                            AND CASE WHEN %L is not null THEN (vr.encuesta_definicion = ANY(%L::int[])) ELSE true END
                        ORDER BY 1, 2
                        $ct$,
                        $ct$
                        SELECT DISTINCT vr.codigo_columna
                        FROM vista_de_respuestas vr
                        WHERE formulario_habilitado = %s
                            AND CASE WHEN %L is not null THEN (vr.encuesta_definicion = ANY(%L::int[])) ELSE true END
                        UNION ALL
                        SELECT DISTINCT (vr.codigo_columna || '_cod') as codigo_columna
                        FROM vista_de_respuestas vr
                        WHERE formulario_habilitado = %s AND vr.numero in (2,3,4,5,9,17,18,19)
                            AND CASE WHEN %L is not null THEN (vr.encuesta_definicion = ANY(%L::int[])) ELSE true END
                        ORDER BY 1
                        $ct$
                    ) AS ct(id_formulario int, %s)
                    $f$,
                    formulario_id, lista_preguntas,lista_preguntas,
                    formulario_id, lista_preguntas,lista_preguntas,
                    formulario_id, lista_preguntas,lista_preguntas,
                    formulario_id, lista_preguntas,lista_preguntas,
                    formulario_id, lista_preguntas,lista_preguntas,
                    formulario_id, lista_preguntas,lista_preguntas,
                    col_list
                );
                        
                -- 3. Ejecutar y devolver el result set
                RETURN QUERY EXECUTE sql;
            END;
            $$;
        SQL;
        
        $this->execute($sql);
    }
    
    /**
     * DOWN: Se ejecuta al hacer 'phinx rollback'.
     * Aquí debemos eliminar la función manualmente.
     */
    public function down()
    {
        
        $this->execute('DROP FUNCTION IF EXISTS encabezado_rtasycodigos_con_parametros');
        
        $this->execute('DROP FUNCTION IF EXISTS rtasycodigos_crosstable_con_parametros');
        
        $this->execute('DROP VIEW IF EXISTS vista_de_respuestas ');
        
        $this->execute('DROP FUNCTION IF EXISTS recuperar_respuesta_ta CASCADE');
    }

}