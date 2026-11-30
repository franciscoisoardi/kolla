<?php

namespace SIU\Kolla\php\rest\v1\habilitaciones_completas;

use SIUToba\rest\rest;
use SIUToba\rest\lib\modelable;
use SIUToba\rest\lib\rest_validador as regla;
use SIU\Kolla\php\rest\v1\modelos\rest_habilitaciones;

class recurso_habilitaciones_completas implements modelable {

    public static function _get_modelos()
    {
        $habilitacion = [
            'habilitacion' => [
                'type' => 'integer',
                'required' => true
            ],
            'fecha_desde' => [
                'required' => true,
                'type' => 'string',
                '_validar' => [
                    regla::OBLIGATORIO,
                    regla::TIPO_DATE => [
                        'format' => 'Y-m-d'
                    ]
                ]
            ],
            'fecha_hasta' => [
                'type' => 'string',
                'required' => true,
                '_validar' => [
                    regla::OBLIGATORIO,
                    regla::TIPO_DATE => [
                        'format' => 'Y-m-d'
                    ]
                ]
            ],
            'paginado' => [
                'type' => 'string',
                '_validar' => [
                    regla::TIPO_ENUM => [
                        'S',
                        'N'
                    ]
                ]
            ],
            'anonima' => [
                'type' => 'string',
                '_validar' => [
                    regla::TIPO_ENUM => [
                        'S',
                        'N'
                    ]
                ]
            ],
            'estilo' => [
                'type' => 'integer',
                '_validar' => [
                    regla::TIPO_INT
                ]
            ],
            'password' => [
                'type' => 'string',
                '_mapeo' => 'password_se'
            ],
            'descripcion' => [
                'type' => 'string',
                'required' => true,
                '_validar' => [
                    regla::OBLIGATORIO,
                    regla::TIPO_TEXTO
                ]
            ],
            'texto_preliminar' => [
                'type' => 'string',
                '_validar' => [
                    regla::TIPO_TEXTO
                ]
            ],
            'generar_codigo_recuperacion' => [
                'type' => 'string',
                '_mapeo' => 'generar_cod_recuperacion',
                '_validar' => [
                    regla::TIPO_ENUM => [
                        'S',
                        'N'
                    ]
                ]
            ],
            'url_imagenes_base' => [
                'type' => 'string',
                '_mapeo' => 'url_imagenes_base'
            ],
            'unidad_gestion' => [
                'type' => 'string',
            ],
            'descarga_pdf' => [
                'type' => 'string',
                '_validar' => [
                    regla::TIPO_ENUM => [
                        'S',
                        'N'
                    ]
                ]
            ],
            'formularos' => [
                'type' => 'array',
                'items' => [
                    '$ref' => 'FormularioHabCompleta'
                ],
            ]
        ];
        
        $pregunta = [
            'encuesta_definicion' => [
                'type' => 'integer'
            ],
            'bloque' => [
                'type' => 'integer'
            ],
            'bloque_nombre' => [
                'type' => 'string'
            ],
            'bloque_descripcion' => [
                'type' => 'string'
            ],
            'bloque_orden' => [
                'type' => 'integer'
            ],
            'encuesta_definicion_pregunta' => [
                'type' => 'integer'
            ],
            'encuesta_definicion_orden' => [
                'type' => 'integer'
            ],
            'encuesta_definicion_obligatoria' => [
                'type' => 'string'
            ],
            'pregunta_nombre' => [
                'type' => 'string'
            ],
            'pregunta_componente' => [
                'type' => 'string'
            ]
        ];
        
        $encuesta = [
            'nombre' => [
                'type' => 'string'
            ],
            'descripcion' => [
                'type' => 'string'
            ],
            'texto_preliminar' => [
                'type' => 'string'
            ],
            'implementada' => [
                'type' => 'string'
            ],
            'estado' => [
                'type' => 'string'
            ],
            'preguntas' => [
                'type' => 'array',
                'items' => [
                    '$ref' => 'PreguntaHabCompleta'
                ]
            ]
        ];
        
        $formulario = [
            'formulario_habilitado' => [
                'type' => 'string'
            ],
            'formulario_habilitado_nombre' => [
                'type' => 'string'
            ],
            'formulario_habilitado_estado' => [
                'type' => 'string'
            ],
            'formulario_habilitado_externo' => [
                'type' => 'string'
            ],
            'formulario_habilitado_concepto' => [
                'type' => 'string'
            ],
            'formulario_habilitado_concepto_externo' => [
                'type' => 'string'
            ],
            'formulario_habilitado_detalle' => [
                'type' => 'array',
                'items' => [
                    '$ref' => 'FormularioHabCompletaDetalle'
                ],
            ],
        ];
        
        $formulario_detalle = [
            'formulario_detalle' => [
                'type' => 'integer'
            ],
            'formulario_detalle_orden' => [
                'type' => 'integer'
            ],
            'formulario_detalle_grupo' => [
                'type' => 'integer'
            ],
            'formulario_detalle_tipo_elemento' => [
                'type' => 'integer'
            ],
            'formulario_detalle_elemento' => [
                'type' => 'integer'
            ],
            'formulario_detalle_elemento_externo' => [
                'type' => 'integer'
            ],
            'formulario_detalle_encuesta' => [
                'type' => 'integer'
            ],
            'encuesta' => [
                'type' => 'object',
                'properties' => $encuesta
            ]
        ];

        return [
            'PreguntaHabCompleta' => $pregunta,
            'EncuestaHabCompleta' => $encuesta,
            'FormularioHabCompleta' => $formulario,
            'FormularioHabCompletaDetalle' => $formulario_detalle,
            'HabilitacionCompleta' => $habilitacion
        ];
    }

    /**
     * @var rest_habilitaciones
     */
    protected $modelo;
    
    function __construct() 
    {
        $this->modelo = \kolla::rest(rest_habilitaciones::class, true);
    }

    /**
     * GET /habilitaciones-completas/id
     *
     * Obtiene los datos de una habilitación junto con sus formularios habilitados y las preguntas
     * que componen las encuestas de los formularios.
     *
     * @param_query $unidad_gestion string [required] ID Unidad de Gestión
     *
     * @response_type habilitacion-completa
     * @summary Obtiene los datos de una habilitación junto con sus formularios habilitados y las preguntas
     * que componen las encuestas de los formularios.
     *
     * @responses 200 {"$ref": "HabilitacionCompleta"}
     * @responses 404 La Unidad de Gestión o la habilitación no existe
     * @responses 500 Error interno
     */
    function get($id_habilitacion) 
    {
        $data = $this->modelo->get_habilitaciones_completas($id_habilitacion);
        
        rest::response()->get($data);
    }
}
