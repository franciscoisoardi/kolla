<?php

class worker_reportes
{
    private $usar_cursor = false;
    private $parametros = [];
    private $formulario_habilitado;
    private $encabezado = null;
    private $data = null;
    private $plain_data = null;
    private $filtros = null;

    /**
     * @param integer $formulario_habilitado ID del formulario habilitado
     * @param array $parametros arreglo con parametros donde puede venir cualquier información en formato clave => valor
     */
    function __construct($formulario_habilitado, $parametros)
    {
        $this->parametros = $parametros;
        $this->formulario_habilitado = $formulario_habilitado;
    }

    function set_cursor($value)
    {
        $this->usar_cursor = $value;
    }

    function set_parametros($params)
    {
        $this->parametros = $params;
    }

    function agregar_parametro($clave, $valor)
    {
        $this->parametros[] = [$clave => $valor];
    }

    function get_encabezado()
    {
        if (!isset($this->encabezado)) {
            $formulario_habilitado = toba::db()->quote($this->formulario_habilitado);

            // Busco el encabezado de las preguntas
            $sql = "
                SELECT
                    *
                FROM
                    encabezado_rtasycodigos_con_parametros($formulario_habilitado)";

            $this->encabezado = toba::db()->consultar_fila($sql)["encabezado_rtasycodigos_con_parametros"];
        }

        return $this->encabezado;
    }

    function set_filtros($filtros)
    {
        $this->filtros = $filtros;
    }

    function run()
    {
        if (!$this->encabezado) {
            kolla::logger()->error("No se pudieron obtener los encabezados necesarios para buscar los resultados del formulario {$this->formulario_habilitado}.");
            return;
        }

        $fecha_desde = $this->parametros['fecha_desde_respondido'] ?? null;
        $fecha_hasta = $this->parametros['fecha_hasta_respondido'] ?? null;

        $clausulas = [];

        if ($fecha_desde && $fecha_hasta) {
            $fecha_desde = toba::db()->quote($fecha_desde);
            $fecha_hasta = toba::db()->quote($fecha_hasta);

            $clausulas[] = "rf.fecha_terminado BETWEEN $fecha_desde AND $fecha_hasta";
        } elseif ($fecha_desde) {
            $fecha_desde = toba::db()->quote($fecha_desde);

            $clausulas[] = "rf.fecha_terminado >= $fecha_desde";
        } elseif ($fecha_hasta) {
            $fecha_hasta = toba::db()->quote($fecha_hasta);

            $clausulas[] = "rf.fecha_terminado <= $fecha_hasta";
        }

        $where = $clausulas
            ? implode(' AND ', $clausulas) . ' OR id_form_respondido = -1'
            : '1=1';

        $formulario_habilitado = toba::db()->quote($this->formulario_habilitado);

        $sql = "
            SELECT
               e.usuario,
               rf.terminado,
               rf.fecha_terminado,
               respuestas.*
            FROM
                rtasycodigos_crosstable_con_parametros($formulario_habilitado) AS respuestas ($this->encabezado)
                LEFT JOIN sge_respondido_formulario rf on rf.respondido_formulario = respuestas.id_form_respondido
                LEFT JOIN sge_respondido_encuestado re on re.respondido_formulario = rf.respondido_formulario
                LEFT JOIN sge_encuestado e on re.encuestado = e.encuestado
            WHERE
                $where
            ORDER BY
                respuestas.id_form_respondido ASC";

        $stream = '';

        if ($this->usar_cursor) {
            // Preparo la consulta para trabajar con cursor
            $stmt = toba::db()->sentencia_preparar($sql, [PDO::ATTR_CURSOR => PDO::CURSOR_SCROLL]);

            // Ejecuto consulta
            $data = toba::db()->sentencia_consultar($stmt);
        } else {
            $data = toba::db()->consultar($sql);
        }

        $this->plain_data = $data;

        if (!empty($data)) {
            $this->encabezado = $data[0]; // La primera fila es el nombre de las columnas
            unset($this->plain_data[0]); // Elimino los nombres para que me queden los cuadros

            foreach ($this->plain_data as $row) {
                $fila = implode('|', $row);
                $stream .=  str_replace(array("\r", "\n"), ' ', $fila). PHP_EOL;
            }
        }

        $this->data = $stream;

        return $stream;
    }

    function get_data_cuadro()
    {
        return $this->plain_data;
    }

    function get_data()
    {
        return $this->data;
    }
}
