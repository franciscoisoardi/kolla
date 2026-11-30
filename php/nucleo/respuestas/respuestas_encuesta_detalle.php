<?php

class respuestas_encuesta_detalle
{
    private $habilitacion;
    private $formulario;
    private $elemento;
    private $bloque;
    private $pregunta;

    public function __construct($habilitacion, $formulario_habilitado_externo, $elemento_externo, $id_bloque = null, $id_pregunta = null)
    {
        $this->habilitacion = (int) $habilitacion;
        $this->formulario = $formulario_habilitado_externo;
        $this->elemento = $elemento_externo;
        $this->bloque = $this->normalizar_id_opcional($id_bloque);
        $this->pregunta = $this->normalizar_id_opcional($id_pregunta);
    }

    /**
     * Equivalente al resultado completo de la funcion PL/pgSQL.
     * Combina las respuestas estandar con las de tablas asociadas.
     */
    public function obtener(): array
    {
        $filas = array_merge($this->obtener_respuestas_estandar(), $this->obtener_respuestas_tablas_asociadas());

        if ($this->bloque !== null) {
            $filas = array_filter($filas, function ($fila) {
                return (int) $fila['bloque'] === $this->bloque;
            });
        }

        usort($filas, function ($a, $b) {
            foreach (['bloque_orden', 'pregunta_orden_bloque'] as $campo) {
                $comparacion = (int) $a[$campo] <=> (int) $b[$campo];
                if ($comparacion !== 0) {
                    return $comparacion;
                }
            }

            if ($a['respuesta_id'] === null) {
                return $b['respuesta_id'] === null ? 0 : 1;
            }
            if ($b['respuesta_id'] === null) {
                return -1;
            }

            return (int) $a['respuesta_id'] <=> (int) $b['respuesta_id'];
        });

        return array_values($filas);
    }

    private function obtener_respuestas_estandar(): array
    {
        $formulario = toba::db()->quote($this->formulario);
        $elemento = is_null($this->elemento) ? 'NULL' : toba::db()->quote($this->elemento);
        $filtro_pregunta = $this->pregunta === null ? 'TRUE' : 'sp.pregunta = ' . $this->pregunta;

        $sql = "
            SELECT
                sed.encuesta_definicion,
                sb.bloque,
                sp.pregunta AS pregunta_id,
                sp.nombre AS pregunta_texto,
                scp.componente,
                CASE WHEN scp.tipo = 'A' THEN 'S' ELSE 'N' END AS es_libre,
                CASE WHEN scp.numero IN (4, 5) THEN 'S' ELSE 'N' END AS es_multiple,
                sed.obligatoria,
                sb.orden AS bloque_orden,
                sed.orden AS pregunta_orden_bloque,
                sb.orden || '_' || sed.orden AS orden_en_encuesta,

                CASE
                    WHEN scp.tipo = 'A' THEN NULL
                    WHEN scp.tipo = 'E'
                     AND scp.componente <> 'label'
                     AND srd2.respuesta_valor <> ''
                        THEN srd2.respuesta_valor::integer
                    WHEN scp.tipo = 'C' THEN sr.respuesta
                END AS respuesta_id,

                spr.orden::character varying AS respuesta_orden,

                CASE
                    WHEN scp.tipo = 'A' THEN srd2.respuesta_valor
                    WHEN scp.tipo = 'E'
                     AND scp.componente <> 'label'
                     AND srd2.respuesta_valor <> ''
                        THEN (
                            SELECT nombre
                            FROM mug_localidades
                            WHERE localidad = srd2.respuesta_valor::integer
                        )
                    WHEN scp.tipo = 'C' THEN sr.valor_tabulado
                END AS respuesta_valor,

                CASE
                    WHEN scp.tipo IN ('A', 'E') THEN COUNT(DISTINCT srd2.respondido_detalle)
                    ELSE COUNT(DISTINCT srd.respondido_detalle)
                END AS elegida_cantidad

            FROM sge_habilitacion sh
                INNER JOIN sge_formulario_habilitado sfh
                    ON sfh.habilitacion = sh.habilitacion
                INNER JOIN sge_formulario_habilitado_detalle sfhd
                    ON sfhd.formulario_habilitado = sfh.formulario_habilitado
                INNER JOIN sge_encuesta_atributo sea
                    ON sea.encuesta = sfhd.encuesta
                LEFT JOIN sge_elemento se
                    ON se.elemento = sfhd.elemento
                INNER JOIN sge_encuesta_definicion sed
                    ON sed.encuesta = sea.encuesta
                INNER JOIN sge_bloque sb
                    ON sb.bloque = sed.bloque
                INNER JOIN sge_pregunta sp
                    ON sp.pregunta = sed.pregunta
                   AND (sp.tabla_asociada = '' OR sp.tabla_asociada IS NULL)
                INNER JOIN sge_componente_pregunta scp
                    ON scp.numero = sp.componente_numero
                LEFT JOIN sge_pregunta_respuesta spr
                    ON spr.pregunta = sp.pregunta
                LEFT JOIN sge_respuesta sr
                    ON sr.respuesta = spr.respuesta
                LEFT JOIN sge_respondido_formulario srf
                    ON srf.formulario_habilitado = sfh.formulario_habilitado
                LEFT JOIN sge_respondido_encuesta sre
                    ON sre.respondido_formulario = srf.respondido_formulario
                   AND sre.formulario_habilitado_detalle = sfhd.formulario_habilitado_detalle
                LEFT JOIN sge_respondido_detalle srd
                    ON srd.respondido_encuesta = sre.respondido_encuesta
                   AND srd.encuesta_definicion = sed.encuesta_definicion
                   AND srd.respuesta_codigo = sr.respuesta
                LEFT JOIN sge_respondido_detalle srd2
                    ON srd2.respondido_encuesta = sre.respondido_encuesta
                   AND srd2.encuesta_definicion = sed.encuesta_definicion

            WHERE sh.habilitacion = {$this->habilitacion}
              AND sfh.formulario_habilitado_externo = {$formulario}
              AND CASE
                    WHEN {$elemento} IS NOT NULL
                        THEN se.elemento_externo = {$elemento}
                    ELSE TRUE
                  END
              AND {$filtro_pregunta}

            GROUP BY
                sed.encuesta_definicion,
                sb.bloque,
                sp.pregunta,
                scp.componente,
                scp.tipo,
                scp.numero,
                sed.obligatoria,
                sed.orden,
                sr.respuesta,
                spr.orden,
                srd.respuesta_valor,
                srd2.respuesta_valor,
                sr.valor_tabulado
        ";

        return toba::db()->consultar($sql);
    }

    private function obtener_respuestas_tablas_asociadas(): array
    {
        $formulario = toba::db()->quote($this->formulario);
        $filtro_pregunta = $this->pregunta === null ? 'TRUE' : 'sp.pregunta = ' . $this->pregunta;

        $sql = "
            SELECT DISTINCT
                sp.pregunta,
                sp.tabla_asociada,
                sp.tabla_asociada_codigo,
                sp.tabla_asociada_descripcion,
                sp.tabla_asociada_orden_campo
            FROM sge_formulario_habilitado sfh
                INNER JOIN sge_formulario_habilitado_detalle sfhd
                    ON sfhd.formulario_habilitado = sfh.formulario_habilitado
                INNER JOIN sge_encuesta_definicion sed
                    ON sed.encuesta = sfhd.encuesta
                INNER JOIN sge_pregunta sp
                    ON sp.pregunta = sed.pregunta
            WHERE sfh.habilitacion = {$this->habilitacion}
              AND sfh.formulario_habilitado_externo = {$formulario}
              AND sp.tabla_asociada <> ''
              AND {$filtro_pregunta}
        ";

        $tablas = toba::db()->consultar($sql);
        $filas = [];

        foreach ($tablas as $tabla) {
            $nombre_tabla = $this->escapar_identificador($tabla['tabla_asociada']);
            $columna_codigo = $this->escapar_identificador($tabla['tabla_asociada_codigo']);
            $columna_descripcion = $this->escapar_identificador($tabla['tabla_asociada_descripcion']);
            $tabla_literal = toba::db()->quote($tabla['tabla_asociada']);

            $elemento_sql = is_null($this->elemento) ? 'NULL' : toba::db()->quote($this->elemento);

            $filtro_elemento = 'TRUE';
            if ($this->elemento !== null && $this->elemento !== '') {
                $filtro_elemento = "se.elemento_externo = {$elemento_sql}";
            }

            $orden_respuesta = ($tabla['tabla_asociada_orden_campo'] === 'codigo')
                ? "ta.{$columna_codigo}::character varying"
                : "ta.{$columna_descripcion}::character varying";

            $consulta = "
                SELECT
                    sed.encuesta_definicion,
                    sb.bloque,
                    sp.pregunta AS pregunta_id,
                    sp.nombre AS pregunta_texto,
                    scp.componente,
                    CASE WHEN scp.tipo = 'A' THEN 'S' ELSE 'N' END AS es_libre,
                    CASE WHEN scp.numero IN (4, 5) THEN 'S' ELSE 'N' END AS es_multiple,
                    sed.obligatoria,
                    sb.orden AS bloque_orden,
                    sed.orden AS pregunta_orden_bloque,
                    sb.orden || '_' || sed.orden AS orden_en_encuesta,
                    ta.{$columna_codigo}::integer AS respuesta_id,
                    {$orden_respuesta} AS respuesta_orden,
                    ta.{$columna_descripcion}::character varying AS respuesta_valor,
                    COUNT(DISTINCT srd.respondido_detalle) AS elegida_cantidad

                FROM sge_encuesta_atributo sea
                    INNER JOIN sge_encuesta_definicion sed
                        ON sed.encuesta = sea.encuesta
                    INNER JOIN sge_bloque sb
                        ON sb.bloque = sed.bloque
                    INNER JOIN sge_pregunta sp
                        ON sp.pregunta = sed.pregunta
                       AND sp.pregunta = {$tabla['pregunta']}
                       AND sp.tabla_asociada = {$tabla_literal}
                    INNER JOIN sge_componente_pregunta scp
                        ON scp.numero = sp.componente_numero
                    CROSS JOIN {$nombre_tabla} ta
                    INNER JOIN sge_formulario_habilitado_detalle sfhd
                        ON sfhd.encuesta = sea.encuesta
                    INNER JOIN sge_formulario_habilitado sfh
                        ON sfh.formulario_habilitado = sfhd.formulario_habilitado
                    INNER JOIN sge_habilitacion sh
                        ON sh.habilitacion = sfh.habilitacion
                    LEFT JOIN sge_elemento se
                        ON se.elemento = sfhd.elemento
                    LEFT JOIN sge_respondido_formulario srf
                        ON srf.formulario_habilitado = sfh.formulario_habilitado
                    LEFT JOIN sge_respondido_encuesta sre
                        ON sre.respondido_formulario = srf.respondido_formulario
                       AND sre.formulario_habilitado_detalle = sfhd.formulario_habilitado_detalle
                    LEFT JOIN sge_respondido_detalle srd
                        ON srd.respondido_encuesta = sre.respondido_encuesta
                       AND srd.encuesta_definicion = sed.encuesta_definicion
                       AND srd.respuesta_codigo = ta.{$columna_codigo}::integer

                WHERE sh.habilitacion = {$this->habilitacion}
                  AND sfh.formulario_habilitado_externo = {$formulario}
                  AND {$filtro_elemento}
                  
                GROUP BY
                    sed.encuesta_definicion,
                    sb.bloque,
                    sp.pregunta,
                    sp.nombre,
                    scp.componente,
                    scp.tipo,
                    scp.numero,
                    sed.obligatoria,
                    sb.orden,
                    sed.orden,
                    ta.{$columna_codigo},
                    ta.{$columna_descripcion}
            ";

            $filas = array_merge($filas, toba::db()->consultar($consulta));
        }

        return $filas;
    }

    private function escapar_identificador(string $identificador): string
    {
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $identificador)) {
            throw new \RuntimeException("Identificador SQL invalido: {$identificador}");
        }

        return '"' . $identificador . '"';
    }

    private function normalizar_id_opcional($valor): ?int
    {
        if ($valor === null || $valor === 'NULL' || $valor === '') {
            return null;
        }

        if (!is_numeric($valor)) {
            throw new \InvalidArgumentException('Los identificadores de bloque y pregunta deben ser numericos.');
        }

        return (int) $valor;
    }
}