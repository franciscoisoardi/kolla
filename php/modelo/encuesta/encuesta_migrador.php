<?php

use SIU\Kolla\SchemaRegistry\{
    SchemaRegistry,
    SchemaValidator
};

class encuesta_migrador
{
    protected $encuesta;
    protected $ug;
    protected $mapeoBloques = [];
    protected $mapeoPreguntas = [];
    protected $mapeoRespuestas = [];
    protected $mapeoDefinicion = [];

    private const SQL_RESERVED_WORDS = [
        'select',
        'insert',
        'update',
        'delete',
        'from',
        'where',
        'join',
        'inner',
        'left',
        'right',
        'group',
        'order',
        'by',
        'having',
        'limit',
        'offset',
        'table',
        'index',
        'constraint',
        'primary',
        'key',
        'foreign',
        'references',
        'create',
        'drop',
        'alter',
        'and',
        'or',
        'not',
        'null'
    ];

    function __construct($encuesta = null)
    {
        $this->encuesta = $encuesta;
    }

    function get_encuesta()
    {
        return $this->encuesta;
    }

    function get_pregunta($codigo)
    {
        return $this->mapeoPreguntas[$codigo];
    }

    function get_pregunta_id($codigo)
    {
        return $this->mapeoPreguntas[$codigo]['pregunta'];
    }

    /**
     * @return SchemaRegistry
     */
    function get_schema_registry()
    {
        return new SchemaRegistry(
            toba::proyecto()->get_path() . '/schemas',
            'https://kolla.local/schema'
        );
    }

    /**
     * Exporta la definición de la encuesta en formato JSON
     * 
     * @return json
     */
    public function exportar()
    {
        $definicion = $this->get_definicion();

        $json = json_encode(array_a_utf8($definicion), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        if ($json === false) {
            toba::logger()->error('Error al codificar JSON: ' . json_last_error_msg());

            throw new toba_error('Error al codificar JSON. Revise el log.');
        }

        // Validar el JSON contra el schema antes de descargarlo
        $registry = $this->get_schema_registry();

        $validator = new SchemaValidator($registry);

        $validator->validateJson($json, 'encuesta');

        return $json;
    }

    /**
     * Importa la definición de la encuesta
     * 
     * @param string $path Path al archivo JSON
     * @param string $ug Unidad de gestión
     */
    function importar($archivo, $ug): void
    {
        $this->ug = $ug;

        $registry = $this->get_schema_registry();

        $validator = new SchemaValidator($registry);

        $validated = $validator->validateFile($archivo, 'encuesta');

        $datos = $validated->getArray();

        $this->validar_semantica($datos);

        // Generación
        try {
            toba::db()->abrir_transaccion();

            $this->importar_encuesta($datos['encuesta']);
            $this->importar_preguntas($datos['preguntas']);
            $this->importar_bloques($datos['bloques']);
            $this->importar_tablas_asociadas($datos['tablas']);
            $this->importar_dependencias($datos['dependencias']);
            $this->importar_cuadros($datos['cuadros']);
            $this->importar_cascadas($datos['cascadas']);

            toba::db()->cerrar_transaccion();
        } catch (toba_error_db $e) {
            toba::db()->abortar_transaccion();

            throw $e;
        }
    }

    /**
     * Validación de códigos, tablas, etc
     * 
     * @todo Faltarían más validaciones de FK, mapeo de valores internos de tablas asociadas, etc
     */
    private function validar_semantica($datos)
    {
        // Recuperamos preguntas y respuestas
        $preguntas = [];
        $respuestas = [];
        $tablas = [];
        foreach ($datos['preguntas'] as $p) {
            $preguntas[$p['codigo']] = $p['tabla_asociada'];
            $ta = $p['tabla_asociada'];

            $this->validar_tabla_asociada($ta ?? null);

            if (isset($ta) && !array_key_exists($ta, $tablas)) {
                $tablas[$ta] = true;
            }

            // Respuestas
            foreach ($p['respuestas'] as $r) {
                if (!array_key_exists($r['codigo'], $respuestas)) {
                    $respuestas[$r['codigo']] = $r['valor'];
                }
            }
        }

        // Recuperamos bloques, definiciones y validamos preguntas
        $bloques = [];
        $definiciones = [];
        foreach ($datos['bloques'] as $b) :
            $bloques[$b['codigo']] = true;

            foreach ($b['preguntas'] as $p) :
                if (!array_key_exists($p['codigo'], $preguntas)) {
                    throw new toba_error("La pregunta '{$p['codigo']}' del bloque '{$b['codigo']}' no existe.");
                }
                $definiciones[$p['definicion']] = $p['codigo'];
            endforeach;

        endforeach;

        // Validamos que las tablas asociadas sean las definidas en las preguntas
        if (!empty($tablas) && !isset($datos['tablas'])) {
            throw new toba_error('Algunas preguntas usan tablas asociadas pero no se encontró la configuración de las mismas.');
        }

        // Análisis de las respuestas de una tabla
        $estructuraTablas = [];

        foreach ($datos['tablas'] as $tabla) {
            // La tabla está incluída como parte de configuración de preguntas?
            if (!isset($tablas[$tabla['nombre']])) {
                throw new toba_error("La tabla {$tabla['nombre']} no forma parte de la definición de preguntas.");
            }

            foreach ($tabla['datos'] as $fila) {
                $estructuraTablas[$tabla['nombre']][] = $fila['codigo'];
            }
        }

        foreach ($datos['tablas'] as $t) {
            if (!isset($tablas[$t['nombre']])) {
                throw new toba_error("La tabla {$t['nombre']} no forma parte de la definición de preguntas.");
            }
            // La marco como analizada
            unset($tablas[$t['nombre']]);
        }

        // Al final del cliclo, no deben quedar tablas 'ta_' sin analizar, de lo contrario faltan definiciones de tablas asociadas.
        foreach (array_keys($tablas) as $t) {
            if (str_starts_with($t, 'ta_')) {
                throw new toba_error("Falta configuración de tabla asociada '$t'");
            }
        }

        // Dependencias
        foreach ($datos['dependencias'] as $d) :
            if (!array_key_exists($d['definicion'], $definiciones)) {
                throw new toba_error("Dependencia apunta a definición inexistente: {$d['definicion']}");
            }

            // Recupero la tabla asociada de la pregunta padre de la definición
            $ta = $preguntas[$definiciones[$d['definicion']]];

            foreach ($d['acciones'] as $a) :
                if (!array_key_exists($a['bloque'], $bloques)) {
                    throw new toba_error("Dependencia {$d['definicion']}: no existe el bloque {$a['bloque']}");
                }

                // Cuando es null, se trata de dependencias sobre bloques.
                if (!is_null($a['pregunta']) && !array_key_exists($a['pregunta'], $preguntas)) {
                    throw new toba_error("Dependencia {$d['definicion']}: no existe la pregunta {$a['pregunta']}");
                }

                // Validar que el valor esté informado en los posibles de la tabla asociada
                if (
                    $ta &&
                    str_starts_with($ta, 'ta_')
                    && !in_array($a['valor'], $estructuraTablas[$ta])
                ) {
                    throw new toba_error("Definición '{$d['definicion']}': el valor '{$a['valor']}' no forma parte de la tabla '$ta'");
                }

                // @todo validar valores que se corresponden con otras tablas que no son asociadas?

                if (isset($a['definicion_target']) && (!array_key_exists($a['definicion_target'], $definiciones))) {
                    throw new toba_error("Dependencia {$d['definicion']}: no existe la definición destino {$a['definicion_target']}");
                }
            endforeach;
        endforeach;

        // Cuadros
        foreach ($datos['cuadros'] as $c) :
            if (!array_key_exists($c['encabezado'], $preguntas)) {
                throw new toba_error("Preguntas cuadro: no existe el encabezado {$c['pregunta']}");
            }

            if (!array_key_exists($c['fila'], $preguntas)) {
                throw new toba_error("Preguntas cuadro: no existe la fila {$c['pregunta']}");
            }
        endforeach;

        // Cascadas
        foreach ($datos['cascadas'] as $c) :
            if (!array_key_exists($c['disparadora'], $preguntas)) {
                throw new toba_error("Cascadas: no existe la disparadora {$c['pregunta']}");
            }

            if (!array_key_exists($c['receptora'], $preguntas)) {
                throw new toba_error("Cascadas: no existe la receptora {$c['pregunta']}");
            }
        endforeach;
    }

    function validar_tabla_asociada(?string $tabla): void
    {
        if ($tabla === null) {
            return;
        }

        $lower = strtolower($tabla);

        if (in_array($lower, self::SQL_RESERVED_WORDS, true)) {
            throw new toba_error("tabla_asociada '{$tabla}' es una palabra reservada SQL");
        }
    }

    private function importar_encuesta(array $encuesta): void
    {
        // Datos del JSON que no van
        unset($encuesta['codigo']);

        $encuesta['unidad_gestion'] = $this->ug;

        $encuesta['implementada'] = 'N';
        $encuesta['estado'] = 'A';

        $sql = sql_array_a_insert('sge_encuesta_atributo', $encuesta);

        toba::db()->ejecutar($sql);

        $this->encuesta = toba::db()->ultimo_insert_id('sge_encuesta_atributo_seq');
    }

    private function importar_preguntas(array $preguntas): void
    {
        $exlcusivas = []; // Mapeo para opción de respuesta exclusiva de cuadros
        foreach ($preguntas as $pregunta) :
            $codigo = $pregunta['codigo'];
            $respuestas = $pregunta['respuestas'];

            // Guardo el mapeo de pregunta/respuesta exlcusiva en una primer pasada hasta tener las respuestas
            if ($pregunta['respuesta_exclusiva']) {
                $exlcusivas[$codigo] = $pregunta['respuesta_exclusiva'];
            }

            // Datos que no van en el insert
            unset($pregunta['codigo']);
            unset($pregunta['respuestas']);
            unset($pregunta['respuesta_exclusiva']);

            $pregunta['unidad_gestion'] = $this->ug;

            $sql = sql_array_a_insert('sge_pregunta', $pregunta);

            toba::db()->ejecutar($sql);

            $this->mapeoPreguntas[$codigo] = [
                'pregunta' => toba::db()->ultimo_insert_id('sge_pregunta_seq'),
                'componente' => $pregunta['componente_numero'],
                'tiene_tabla_asociada' => $pregunta['tabla_asociada'] !== null && trim($pregunta['tabla_asociada']) !== ''
            ];

            $this->importar_respuestas($codigo, $respuestas);
        endforeach;

        // Segunda pasada para exclusivas cuando ya tengo la info de preguntas y respuestas
        foreach($exlcusivas as $pregunta => $respuesta) {
            if ($this->mapeoPreguntas[$pregunta]['tiene_tabla_asociada']) {
                $sql = sql_array_a_insert(
                    'sge_pregunta_respuesta_exclusiva',
                    [
                        'pregunta' => $this->mapeoPreguntas[$pregunta]['pregunta'],
                        'respuesta' => $respuesta
                    ]);
            } else {
                $sql = sql_array_a_insert(
                    'sge_pregunta_respuesta_exclusiva',
                    [
                        'pregunta' => $this->mapeoPreguntas[$pregunta]['pregunta'],
                        'respuesta' => $this->mapeoRespuestas[$respuesta]
                    ]);
            }

            toba::db()->ejecutar($sql);
        }
    }

    private function importar_respuestas($pregunta, $respuestas)
    {
        if (empty($respuestas)) {
            return;
        }

        foreach ($respuestas as $respuesta) :
            // Si no existe la respuesta
            if (!array_key_exists($respuesta['codigo'], $this->mapeoRespuestas)) {
                $sql = sql_array_a_insert('sge_respuesta', [
                    'valor_tabulado' => $respuesta['valor'],
                    'unidad_gestion' => $this->ug
                ]);

                toba::db()->ejecutar($sql);

                $this->mapeoRespuestas[$respuesta['codigo']] = toba::db()->ultimo_insert_id('sge_respuesta_seq');
            }

            $sql = sql_array_a_insert('sge_pregunta_respuesta', [
                'respuesta' => $this->mapeoRespuestas[$respuesta['codigo']],
                'pregunta' => $this->get_pregunta_id($pregunta),
                'orden' => $respuesta['orden']
            ]);

            toba::db()->ejecutar($sql);
        endforeach;
    }

    /**
     * Importa definición de bloques, sus preguntas y respuestas que no son parte de tablas asociadas
     */
    private function importar_bloques(array $bloques): void
    {
        if (empty($bloques)) {
            return;
        }

        foreach ($bloques as $bloque) :
            if (!array_key_exists($bloque['codigo'], $this->mapeoBloques)) {
                $sql = sql_array_a_insert('sge_bloque', [
                    'nombre' => $bloque['nombre'],
                    'descripcion' => $bloque['descripcion'],
                    'orden' => $bloque['orden']
                ]);

                toba::db()->ejecutar($sql);

                $this->mapeoBloques[$bloque['codigo']] = toba::db()->ultimo_insert_id('sge_bloque_seq');
            }

            $this->importar_preguntas_bloque($bloque['codigo'], $bloque['preguntas']);
        endforeach;
    }

    private function importar_preguntas_bloque($bloque, $preguntas)
    {
        if (empty($preguntas)) {
            return;
        }

        foreach ($preguntas as $pregunta) :
            $sql = sql_array_a_insert('sge_encuesta_definicion', [
                'encuesta' => $this->get_encuesta(),
                'bloque' => $this->mapeoBloques[$bloque],
                'pregunta' => $this->get_pregunta_id($pregunta['codigo']),
                'orden' => $pregunta['orden'],
                'obligatoria' => $pregunta['obligatoria'],
            ]);

            toba::db()->ejecutar($sql);

            // Guardo el mapeo para utilizarlo más adelante
            $this->mapeoDefinicion[$pregunta['definicion']] = [
                'definicion' => toba::db()->ultimo_insert_id('sge_encuesta_definicion_seq'),
                'pregunta' => $pregunta['codigo']
            ];
        endforeach;
    }

    private function importar_tablas_asociadas(array $tablas): void
    {
        if (empty($tablas)) {
            return;
        }

        foreach ($tablas as $tabla) :
            // Si la tabla ya existe, no la importo nuevamente
            if (!toba::db()->existe_tabla(toba::db()->get_schema(), $tabla['nombre'])) {
                $this->importar_tabla($tabla);
            }
        endforeach;
    }

    private function importar_tabla($tabla)
    {
        // Estructura
        $defCampos = [];
        $columnas = [];
        foreach ($tabla['campos'] as $campo) :
            $tipo = $campo['tipo'];

            // Si tiene longitud (y no es -1)
            if ($campo['longitud'] > 0 && stripos($tipo, 'char') !== false) {
                $tipo .= "({$campo['longitud']})";
            }

            $nulo = $campo['nulo'] ? '' : 'NOT NULL';
            $defCampos[] = "{$campo['nombre']} {$tipo} {$nulo}";

            $columnas[] = $campo['nombre'];
        endforeach;

        // Crear la tabla
        $sql = "CREATE TABLE {$tabla['nombre']} (" . implode(', ', $defCampos) . ");";

        toba::db()->ejecutar($sql);

        // Comentario de la tabla (si existe)
        if (!empty($tabla['descripcion'])) {
            $comentario = toba::db()->quote($tabla['descripcion']);
            $sql = "COMMENT ON TABLE {$tabla['nombre']} IS {$comentario}";
            toba::db()->ejecutar($sql);
        }

        // Datos
        foreach ($tabla['datos'] as $fila) :
            // Todos los datos de la fila
            $datos = toba::db()->quote(array_intersect_key($fila, array_flip($columnas)));

            $sql = "INSERT INTO {$tabla['nombre']} (" . implode(', ', $columnas) . ") VALUES (" . implode(', ', $datos) . ")";

            toba::db()->ejecutar($sql);
        endforeach;

        // Asociar a unidad de gestión
        $sql = sql_array_a_insert('sge_tabla_asociada', [
            'tabla_asociada_nombre' => $tabla['nombre'],
            'unidad_gestion' => $this->ug
        ]);

        toba::db()->ejecutar($sql);
    }

    private function importar_dependencias(array $dependencias): void
    {
        if (empty($dependencias)) {
            return;
        }

        $mapeoDependencia = [];
        foreach ($dependencias as $dep) :
            if (!array_key_exists($dep['definicion'], $mapeoDependencia)) {
                $sql = sql_array_a_insert(
                    'sge_pregunta_dependencia',
                    ['encuesta_definicion' => $this->mapeoDefinicion[$dep['definicion']]['definicion']]
                );

                toba::db()->ejecutar($sql);

                $mapeoDependencia[$dep['definicion']] = toba::db()->ultimo_insert_id('sge_pregunta_dependencia_seq');
            }

            $this->importar_acciones(
                $this->mapeoDefinicion[$dep['definicion']]['pregunta'],
                $mapeoDependencia[$dep['definicion']],
                $dep['acciones']
            );
        endforeach;
    }

    private function importar_acciones($padre, $definicion, $acciones)
    {
        /**
         * Recupero info de la estructura del padre.
         * Me permite decidir si busco el mapeo de la respuesta o es interno de:
         *  - Tabla asociada
         *  - Componente localidad, localidad y código postal
         */
        $pregunta = $this->get_pregunta($padre);

        foreach ($acciones as $accion) :
            // En depdendencias de bloques
            if (isset($accion['definicion_target'])) {
                $encuesta_definicion = $this->mapeoDefinicion[$accion['definicion_target']]
                    ? $this->mapeoDefinicion[$accion['definicion_target']]['definicion']
                    : null;
            } else {
                $encuesta_definicion = null;
            }

            $sql = sql_array_a_insert(
                'sge_pregunta_dependencia_definicion',
                [
                    'pregunta_dependencia' => $definicion,
                    'bloque' => $this->mapeoBloques[$accion['bloque']],
                    'pregunta' => $this->mapeoPreguntas[$accion['pregunta']]['pregunta'] ?? null,
                    'condicion' => $accion['condicion'],
                    'valor' => $this->buscar_respuesta($pregunta, $accion['valor']),
                    'accion' => $accion['accion'],
                    'encuesta_definicion' => $encuesta_definicion,
                ]
            );

            toba::db()->ejecutar($sql);
        endforeach;
    }

    private function buscar_respuesta($pregunta, $valor)
    {
        if (
            $pregunta['tiene_tabla_asociada'] === true ||
            in_array($pregunta['componente'], [
                kolla_componente::LOCALIDAD,
                kolla_componente::LOCALIDAD_Y_CP,
                kolla_componente::FECHA_CALCULO_ANIOS
            ])
        ) {
            // @todo esto hay que validarlo semánticamente, si el valor se corresponde con valor de tabla_asociada o de componente interno
            $v = $valor;
        } else if (!isset($this->mapeoRespuestas[$valor])) {
            throw new toba_error("No existe el valor '{$valor}' entre los datos de respuestas.");
        } else {
            $v = $this->mapeoRespuestas[$valor];
        }

        return $v;
    }

    private function importar_cuadros(array $cuadros): void
    {
        if (empty($cuadros)) {
            return;
        }

        foreach ($cuadros as $cuadro) :
            $sql = sql_array_a_insert('sge_pregunta_cuadro', [
                'pregunta_encabezado' => $this->get_pregunta_id($cuadro['encabezado']),
                'pregunta_fila' => $this->get_pregunta_id($cuadro['fila'])
            ]);

            toba::db()->ejecutar($sql);
        endforeach;
    }

    private function importar_cascadas(array $cascadas): void
    {
        if (empty($cascadas)) {
            return;
        }

        foreach ($cascadas as $cascada):
            $sql = sql_array_a_insert('sge_pregunta_cascada', [
                'pregunta_disparadora' => $this->get_pregunta_id($cascada['disparadora']),
                'pregunta_receptora' => $this->get_pregunta_id($cascada['receptora'])
            ]);

            toba::db()->ejecutar($sql);
        endforeach;
    }

    private function get_definicion()
    {
        $registry = $this->get_schema_registry();

        // Estructura base del JSON
        $definicion = [
            'schema_version' => $registry->defaultVersion('encuesta'),
            'encuesta' => [],
            'preguntas' => [],
            'bloques' => [],
            'tablas' => [],
            'dependencias' => [],
            'cuadros' => [],
            'cascadas' => [],
            'metadatos' => []
        ];

        $mapeoPreguntas = []; // Preguntas analizadas
        $mapeoBloques = []; // Bloques analizados
        $mapeoRespuestas = [];
        $tablasAsociadas = []; // Tablas asociadas
        $claves = [];

        // Desde la BD
        $preguntas = $this->get_preguntas();
        $respuestas = $this->get_respuestas();
        $dependencias = $this->get_dependencias();

        // Análisis de respuestas de las preguntas
        $pr = [];
        foreach ($respuestas as $respuesta) :
            if (!array_key_exists($respuesta['pregunta'], $pr)) {
                $pr[$respuesta['pregunta']] = [];
            }

            if (!array_key_exists($respuesta['respuesta'], $mapeoRespuestas)) {
                $codigo = 'R' . str_pad(count($mapeoRespuestas) + 1, 4, '0', STR_PAD_LEFT);
                $mapeoRespuestas[$respuesta['respuesta']] = $codigo;
            } else {
                $codigo = $mapeoRespuestas[$respuesta['respuesta']];
            }

            $pr[$respuesta['pregunta']][] = [
                'codigo' => $codigo,
                'valor' => $respuesta['valor_tabulado'],
                'orden' => $respuesta['orden']
            ];
        endforeach;

        // Análisis de preguntas
        foreach ($preguntas as $key => $pregunta) :
            // Atributos de la encuesta
            if (empty($definicion['encuesta'])) :
                $definicion['encuesta'] = [
                    'codigo' => 'E0001',
                    'nombre' => $pregunta['encuesta_nombre'],
                    'descripcion' => $pregunta['encuesta_descripcion'],
                    'texto_preliminar' => $pregunta['texto_preliminar']
                ];
            endif;

            // Pregunta
            if (!array_key_exists($pregunta['pregunta'], $mapeoPreguntas)) :
                $codigo = 'P' . str_pad(count($mapeoPreguntas) + 1, 4, '0', STR_PAD_LEFT);
                $mapeoPreguntas[$pregunta['pregunta']] = $codigo;

                // Se trata de una tabla asociada definida por el usuario?
                if (str_starts_with($pregunta['tabla_asociada'], 'ta_')) :
                    // Guardo un mapeo para luego crear la estructura más adelante
                    if (!array_key_exists($pregunta['tabla_asociada'], $tablasAsociadas)) :
                        $tabla = uniqid('ta_');

                        $columnas = toba::db()->get_definicion_columnas($pregunta['tabla_asociada']);

                        // Metadatos de la tabla
                        $tablasAsociadas[$pregunta['tabla_asociada']] = [
                            'nombre' => $tabla,
                            'descripcion' => act_tablas_asociadas::get_comentario($pregunta['tabla_asociada']),
                            'campos' => [],
                            'datos' => []
                        ];

                        // Definición de columnas de la tabla
                        foreach ($columnas as $columna) :
                            $tablasAsociadas[$pregunta['tabla_asociada']]['campos'][] = [
                                'nombre' => $columna['nombre'],
                                'tipo' => $columna['tipo_sql'],
                                'longitud' => $columna['tipo_longitud'],
                                'nulo' => $columna['not_null'] == 1
                            ];
                        endforeach;

                        // Datos de la tabla
                        $tablasAsociadas[$pregunta['tabla_asociada']]['datos'] = $this->get_datos_tabla_asociada(
                            $pregunta['tabla_asociada'],
                            $pregunta['tabla_asociada_codigo'],
                            $pregunta['tabla_asociada_descripcion']
                        );
                    else : // Si existe, recupero el nombre nuevo
                        $tabla = $tablasAsociadas[$pregunta['tabla_asociada']]['nombre'];
                    endif;

                    // Inicializo el campo con el nuevo nombre de la tabla
                    $pregunta['tabla_asociada'] = $tabla;
                endif;

                // Siempre mandar null si no tiene tabla asociada
                if ($pregunta['tabla_asociada'] !== null && trim($pregunta['tabla_asociada']) !== '') {
                    $tabla = $pregunta['tabla_asociada'];
                    $respuesta_exclusiva = $pregunta['respuesta_exclusiva'];
                } else {
                    $tabla = null;
                    $respuesta_exclusiva = $mapeoRespuestas[$pregunta['respuesta_exclusiva']] ?? null;
                }

                $definicion['preguntas'][] = [
                    'codigo' => $codigo,
                    'nombre' => $pregunta['nombre'],
                    'componente_numero' => $pregunta['componente_numero'],
                    'tabla_asociada' => $tabla,
                    'tabla_asociada_codigo' => $pregunta['tabla_asociada_codigo'],
                    'tabla_asociada_descripcion' => $pregunta['tabla_asociada_descripcion'],
                    'tabla_asociada_orden_campo' => $pregunta['tabla_asociada_orden_campo'],
                    'tabla_asociada_orden_tipo' => $pregunta['tabla_asociada_orden_tipo'],
                    'unidad_gestion' => $pregunta['unidad_gestion'],
                    'descripcion_resumida' => $pregunta['descripcion_resumida'],
                    'ayuda' => $pregunta['ayuda'],
                    'oculta' => $pregunta['oculta'],
                    'visualizacion_horizontal' => $pregunta['visualizacion_horizontal'],
                    'minimo_selecciones' => $pregunta['minimo_selecciones'],
                    'maximo_selecciones' => $pregunta['maximo_selecciones'],
                    'expandir_ayuda' => $pregunta['expandir_ayuda'],
                    'utiliza_datos_tabla' => $pregunta['utiliza_datos_tabla'],
                    'intervalo_salto' => $pregunta['intervalo_salto'],
                    'dependiente_cuadro' => $pregunta['dependiente_cuadro'],
                    'visualizacion_interruptor' => $pregunta['visualizacion_interruptor'],
                    'fecha_limite_inferior' => $pregunta['fecha_limite_inferior'],
                    'fecha_limite_superior' => $pregunta['fecha_limite_superior'],
                    'respuesta_exclusiva' => $respuesta_exclusiva,
                    'respuestas' => $pr[$pregunta['pregunta']] ?? []
                ];
            endif;

            // Análisis de de bloques
            if (!array_key_exists($pregunta['bloque'], $mapeoBloques)) :
                $codigo = 'B' . str_pad(count($mapeoBloques) + 1, 4, '0', STR_PAD_LEFT);

                $mapeoBloques[$pregunta['bloque']] = [
                    'codigo' => $codigo,
                    'nombre' => $pregunta['bloque_nombre'],
                    'descripcion' => $pregunta['bloque_descripcion'],
                    'orden' => $pregunta['bloque_orden'],
                    'preguntas' => []
                ];
            endif;

            // Guardo referencias para encuesta_definicion
            $ed = 'D' . str_pad($key + 1, 6, '0', STR_PAD_LEFT);
            $claves[$pregunta['encuesta_definicion']] = $ed;

            $mapeoBloques[$pregunta['bloque']]['preguntas'][] = [
                'codigo' => $mapeoPreguntas[$pregunta['pregunta']],
                'definicion' => $ed,
                'obligatoria' => $pregunta['obligatoria'],
                'orden' => $pregunta['orden'],
            ];
        endforeach;

        // Estructura para el JSON
        $definicion['bloques'] = array_values($mapeoBloques);
        $definicion['tablas'] = array_values($tablasAsociadas);

        // Análisis de dependencias
        $deps = [];
        foreach ($dependencias as $dependencia) :
            if (!array_key_exists($dependencia['encuesta_definicion'], $deps)) {
                $deps[$dependencia['encuesta_definicion']] = [
                    'definicion' => $claves[$dependencia['encuesta_definicion']],
                    'acciones' => []
                ];
            }

            /**
             * No hay que mapear valores de respuestas si la pregunta:
             * 
             * - Tiene tabla asociada
             * - Componente localidad, localidad y código postal
             * 
             * ya que utilizan el valor crudo
             */
            
            if (
                $dependencia['tiene_tabla_asociada'] ||
                in_array($dependencia['componente_numero'], [
                    kolla_componente::LOCALIDAD,
                    kolla_componente::LOCALIDAD_Y_CP,
                    kolla_componente::FECHA_CALCULO_ANIOS
                ])
            ) {
                // @todo esto hay que validarlo semánticamente, si el valor se corresponde con valor de tabla_asociada o de componente interno
                $valor = $dependencia['valor'];
            } else if (!isset($mapeoRespuestas[$dependencia['valor']])) {
                throw new toba_error("No existe el valor '{$dependencia['valor']}' entre los datos de respuestas.");
            } else {
                $valor = $mapeoRespuestas[$dependencia['valor']];
            }

            $deps[$dependencia['encuesta_definicion']]['acciones'][] = [
                'bloque' => $mapeoBloques[$dependencia['bloque']]['codigo'],
                'pregunta' => $mapeoPreguntas[$dependencia['pregunta']] ?? null, // Cuando se trata de acciones sobre bloques, pregunta es null
                'condicion' => $dependencia['condicion'],
                'valor' => $valor,
                'accion' => $dependencia['accion'],
                'definicion_target' => $claves[$dependencia['encuesta_definicion_target']] ?? null, // Cuando se trata de acciones sobre bloques
            ];
        endforeach;

        // Análisis de cuadros
        $pc = $this->get_preguntas_cuadro();
        $preguntasCuadro = [];
        foreach ($pc as $p) :
            $preguntasCuadro[] = [
                'encabezado' => $mapeoPreguntas[$p['pregunta_encabezado']],
                'fila' => $mapeoPreguntas[$p['pregunta_fila']],
            ];
        endforeach;

        // Análisis de cascadas
        $pc = $this->get_cascadas();
        $preguntasCascada = [];
        foreach ($pc as $p) :
            $preguntasCascada[] = [
                'disparadora' => $mapeoPreguntas[$p['pregunta_disparadora']],
                'receptora' => $mapeoPreguntas[$p['pregunta_receptora']],
            ];
        endforeach;

        // Estructura para el JSON
        $definicion['dependencias'] = array_values($deps);
        $definicion['cuadros'] = $preguntasCuadro;
        $definicion['cascadas'] = $preguntasCascada;

        $definicion['metadatos'] = [
            'exportado_por' => toba::usuario()->get_id(),
            'fecha_exportacion' => (new DateTime())->format(DateTime::ATOM), // Formato RFC 3339 para Json y Opis
            'version_kolla' => toba::proyecto()->get_version()->__toString()
        ];

        return $definicion;
    }

    private function get_datos_tabla_asociada($tabla, $codigo, $descripcion)
    {
        $sql = "
            SELECT
                t.$codigo AS codigo,
                t.$descripcion AS descripcion
            FROM
                $tabla AS t";

        return toba::db()->consultar($sql);
    }

    private function get_preguntas()
    {
        $encuesta = toba::db()->quote($this->get_encuesta());

        $sql = "
            SELECT
                -- Atributos
                ea.nombre AS encuesta_nombre,
                ea.descripcion AS encuesta_descripcion,
                ea.texto_preliminar,
                ea.implementada,
                ea.estado,
                -- Definición
                ed.encuesta_definicion,
                ed.encuesta,
                ed.bloque,
                ed.orden,
                ed.obligatoria,
                -- Bloque
                b.nombre AS bloque_nombre,
                b.descripcion AS bloque_descripcion,
                b.orden AS bloque_orden,
                -- Pregunta
                p.*,
                respuesta AS respuesta_exclusiva
            FROM
                sge_encuesta_atributo AS ea
                JOIN sge_encuesta_definicion AS ed ON ea.encuesta = ed.encuesta
                JOIN sge_pregunta AS p ON ed.pregunta = p.pregunta
                JOIN sge_bloque AS b ON ed.bloque = b.bloque
                LEFT OUTER JOIN sge_pregunta_respuesta_exclusiva AS ex ON p.pregunta = ex.pregunta
            WHERE
                ea.encuesta = $encuesta
            ORDER BY
                bloque_orden,
                orden";

        return toba::db()->consultar($sql);
    }

    private function get_respuestas()
    {
        $encuesta = toba::db()->quote($this->get_encuesta());

        $sql = "
            SELECT
                pr.pregunta,
                pr.respuesta,
                r.valor_tabulado,
                pr.orden
            FROM
                sge_pregunta_respuesta AS pr
                JOIN sge_respuesta AS r ON pr.respuesta = r.respuesta
            WHERE
                EXISTS(
                    SELECT
                        1
                    FROM
                        sge_encuesta_definicion AS d
                    WHERE
                            d.pregunta = pr.pregunta
                        AND d.encuesta = $encuesta)
            ORDER BY
                pregunta,
                orden";

        return toba::db()->consultar($sql);
    }

    private function get_dependencias()
    {
        $encuesta = toba::db()->quote($this->get_encuesta());

        $sql = "
            SELECT
                pd.encuesta_definicion,
                pdd.dependencia_definicion,
                pdd.pregunta_dependencia,
                pdd.bloque,
                pdd.pregunta,
                pdd.condicion,
                pdd.valor,
                pdd.accion,
                pdd.encuesta_definicion AS encuesta_definicion_target,
                NULLIF(trim(p.tabla_asociada), '') IS NOT NULL AS tiene_tabla_asociada,
                c.componente,
                c.numero as componente_numero
            FROM
                sge_pregunta_dependencia_definicion AS pdd
                JOIN sge_pregunta_dependencia AS pd ON pdd.pregunta_dependencia = pd.pregunta_dependencia
                JOIN sge_encuesta_definicion AS ed ON ed.encuesta_definicion = pd.encuesta_definicion
                JOIN sge_pregunta AS p ON ed.pregunta = p.pregunta
                JOIN sge_componente_pregunta AS c ON c.numero = p.componente_numero
            WHERE
                ed.encuesta = $encuesta";

        return toba::db()->consultar($sql);
    }

    private function get_preguntas_cuadro()
    {
        $encuesta = toba::db()->quote($this->get_encuesta());

        $sql = "
            SELECT
                pc.pregunta_encabezado,
                pc.pregunta_fila
            FROM
                sge_pregunta_cuadro AS pc
                JOIN sge_encuesta_definicion AS ed ON ed.pregunta = pc.pregunta_encabezado AND ed.encuesta = $encuesta";

        return toba::db()->consultar($sql);
    }

    private function get_cascadas()
    {
        $encuesta = toba::db()->quote($this->get_encuesta());

        $sql = "
            SELECT
                c.pregunta_disparadora,
                c.pregunta_receptora
            FROM
                sge_pregunta_cascada AS c
                JOIN sge_encuesta_definicion AS ed ON ed.pregunta = c.pregunta_disparadora AND ed.encuesta = $encuesta";

        return toba::db()->consultar($sql);
    }
}
