<?php

namespace SIU\Kolla\php\rest\v1\habilitaciones;

use SIUToba\rest\rest;
use SIUToba\rest\lib\modelable;
use SIUToba\rest\lib\rest_validador as regla;
use SIUToba\rest\lib\rest_hidratador;
use SIU\Kolla\php\rest\v1\modelos\rest_habilitaciones;

class recurso_habilitaciones implements modelable 
{
    /**
	 *
	 * @var rest_habilitaciones
	 */
	protected $modelo;
    
	function __construct() 
    {
		$this->modelo = \kolla::rest(rest_habilitaciones::class, true);
	}
	
	static function _get_modelos()
    {
		$habilitacion = array (
            'habilitacion' => array(
                'type' => 'integer'
            ),
            'fecha_desde' => array (
                'type'      => 'string',
                'required'  => true,
                '_validar'  => array (
                    regla::OBLIGATORIO,
                    regla::TIPO_DATE => array (
                            'format' => 'Y-m-d' 
                    ),
                ),
            ),
            'fecha_hasta' => array (
                'type'     => 'string',
                'required' => true,
                '_validar' => array (
                    regla::OBLIGATORIO,
                    regla::TIPO_DATE => array (
                        'format' => 'Y-m-d' 
                    ),
                ),
            ),
            'paginado' => array (
                'type'     => 'string',
                '_validar' => array (
                    regla::TIPO_ENUM => array ('S', 'N') 
                ),
            ),
            'anonima' => array (
                'type'     => 'string',
                '_validar' => array (
                    regla::TIPO_ENUM => array ('S', 'N')
                ),
            ),
            'publica' => array (
                'type'     => 'string',
                '_validar' => array (
                    regla::TIPO_ENUM => array ('S', 'N')
                ),
            ),
            'estilo' => array (
                'type'     => 'string',
                '_validar' => array (
                    regla::TIPO_INT
                ),
            ),
            'password' => array (
                'type'   => 'string',
                '_mapeo' => 'password_se' 
            ),
            'descripcion' => array (
                'type'     => 'string',
                'required' => true,
                '_validar' => array (
                    regla::OBLIGATORIO,
                    regla::TIPO_TEXTO 
                ),
            ),
            'texto_preliminar' => array (
                'type'     => 'string',
                '_validar' => array (
                    regla::TIPO_TEXTO
                ),
            ),
            'generar_codigo_recuperacion' => array (
                'type'     => 'string',
                '_mapeo'   => 'generar_cod_recuperacion',
                '_validar' => array (
                    regla::TIPO_ENUM => array ('S', 'N')
                ),
            ),
            'url_imagenes_base' => array (
                'type'   => 'string',
                '_mapeo' => 'url_imagenes_base' 
            ),
            'unidad_gestion' => array (
                'type'   => 'string',
            ),
            'descarga_pdf' => array (
                'type'   => 'string',
                '_validar' => array (
                    regla::TIPO_ENUM => array ('S', 'N')
                ),
            ),
            'permite_respuesta_parcial' => array(
                'type'   => 'string',
                '_validar' => array (
                    regla::TIPO_ENUM => array ('S', 'N')
                ),
            ),
		);
        
		$formulario = array (
            'formulario' => array (
                'type'     => 'string',
                '_mapeo'   => 'formulario_habilitado_externo',
                '_validar' => array (
                    regla::TIPO_ALPHANUM,
                    regla::OBLIGATORIO,
                    regla::TIPO_TEXTO 
                ),
            ),
            'nombre' => array (
                'type'     => 'string',
                'required' => false,
                '_validar' => array (
                        regla::OBLIGATORIO,
                        regla::TIPO_TEXTO 
                ),
            ),
            'concepto' => array (
                'type'     => 'string',
                '_mapeo'   => 'concepto_externo',
                '_validar' => array (
                    regla::TIPO_ALPHANUM,
                    regla::TIPO_LONGITUD => array (
                            'min' => 1,
                            'max' => 100 
                    ), 
                ),
            ),
            'estado' => array (
                'type'     => 'string',
                '_validar' => array (
                    regla::OBLIGATORIO,
                    regla::TIPO_ENUM => array ('A', 'B') 
                ),
            ),
            'detalle' => array (
                'type'     => 'array',
                'items' => [
                    '$ref' => 'FormularioDetalle'
                ],
                'required' => true,
                '_validar' => array (
                    regla::OBLIGATORIO 
                ),
            ),
		);
        
		$nueva_habilitacion = array(
            'habilitacion' => array(
                'type'     => 'string',
                '_validar' => array(
                    regla::TIPO_ALPHANUM 
                ),
            ),
		);
        
        $estilo = array(
            'estilo' => array(
                'type' => 'integer',
            ),
            'descripcion' => array(
                'type' => 'string',
            ),
        );
        
        $habilitacionPost = $habilitacion;
        
        unset($habilitacionPost['habilitacion']);
        
        $formulario_terminado = [
            'fecha_terminado' => [
                'type' => 'string'
            ],
        ];
        
        $url_habilitacion = [
            'habilitacion' => array (
                'type'     => 'integer'
            ),
            'formulario' => array (
                'type'     => 'string',
                '_mapeo'   => 'formulario_habilitado'
            ),
            'formulario_nombre' => array (
                'type'     => 'string',
                '_mapeo'   => 'formulario_habilitado_nombre'
            ),
            'apellidos' => array (
                'type'     => 'string'
            ),
            'nombres' => array (
                'type'     => 'string'
            ),
            'documento_numero' => array (
                'type'     => 'string'
            ),
            'url' => array (
                'type'     => 'string'
            ),
        ];
        
        $form_respuestas = [
            'formulario_habilitado' => [
                'type' => 'integer'
            ],
            'fecha_inicio' => [
                'type' => 'string'
            ],
            'fecha_terminado' => [
                'type' => 'string'
            ],
            'respuesta_codigo' => [
                'type' => 'integer'
            ],
            'respuesta_valor' => [
                'type' => 'string'
            ],
            'encuesta_definicion' => [
                'type' => 'integer'
            ],
            'encuesta' => [
                'type' => 'integer'
            ],
            'orden_encuesta' => [
                'type' => 'integer'
            ],
            'orden_bloque' => [
                'type' => 'integer'
            ],
            'bloque_nombre' => [
                'type' => 'string'
            ],
            'orden_pregunta' => [
                'type' => 'integer'
            ],
            'pregunta' => [
                'type' => 'string'
            ],
            'pregunta_nombre' => [
                'type' => 'string'
            ],
            'componente' => [
                'type' => 'string'
            ],
            'tabla_asociada' => [
                'type' => 'string'
            ],
            'encuesta_nombre' => [
                'type' => 'string'
            ],
            'elemento_nombre' => [
                'type' => 'string'
            ],
            'concepto_nombre' => [
                'type' => 'string'
            ],
            'concepto_externo' => [
                'type' => 'string'
            ],
            'elemento_externo' => [
                'type' => 'string'
            ],
            'numero' => [
                'type' => 'string'
            ],
            'codigo_columna' => [
                'type' => 'string'
            ],
        ];
        
        $formulario_detalle = [
            'encuesta' => [
                'type' => 'integer'
            ],
            'elemento' => [
                'type' => 'string'
            ],
            'orden' => [
                'type' => 'integer'
            ],
        ];
        
        $ep = [
            'encuesta' => [
                'type' => 'integer'
            ],
            'nombre' => [
                'type' => 'string'
            ],
            'descripcion' => [
                'type' => 'string'
            ],
            'elemento' => [
                'type' => 'string'
            ],
            'orden' => [
                'type' => 'integer'
            ],
            'detalle' => [
                'type' => 'array',
                'items' => [
                    '$ref' => 'EncuestaPreguntaRespuesta'
                ]
            ]
        ];
        
        $epr = [
            'id_pregunta_bloque_encuesta' => [
                'type' => 'integer'
            ],
            'bloque' => [
                'type' => 'integer'
            ],
            'pregunta_id' => [
                'type' => 'integer'
            ],
            'pregunta_texto' => [
                'type' => 'string'
            ],
            'componente' => [
                'type' => 'string'
            ],
            'es_libre' => [
                'type' => 'string'
            ],
            'es_multiple' => [
                'type' => 'string'
            ],
            'obligatoria' => [
                'type' => 'string'
            ],
            'pregunta_orden_bloque' => [
                'type' => 'integer'
            ],
            'respuestas' => [
                'type' => 'array',
                'items' => [
                    '$ref' => 'EncuestaPreguntaRespuestaEleccion'
                ]
            ]
        ];
        
        $epre = [
            'respuesta_id' => [
                'type' => 'integer'
            ],
            'respuesta_valor' => [
                'type' => 'string'
            ],
            'elegida_veces' => [
                'type' => 'integer'
            ],
        ];
        
        $resumen = $ep;
        $resumen_pregunta = $epr;
        
        unset($resumen_pregunta['id_pregunta_bloque_encuesta']);
        unset($resumen_pregunta['respuestas']);
        
        $resumen_pregunta['bloque_orden'] = [
            'type' => 'integer'
        ];
        $resumen_pregunta['orden_en_encuesta'] = [
            'type' => 'string'
        ];
        $resumen_pregunta['opciones_respuesta'] = [
            'type' => 'integer'
        ];
        $resumen_pregunta['elegidas_cantidad'] = [
            'type' => 'integer'
        ];
        
        $resumen['detalle'] = [
            'type' => 'array',
            'items' => [
                '$ref' => 'EncuestaResumenPregunta'
            ]
        ];
        
         $formularioEditar = [
            'prorroga_hasta' => [
                'type' => 'string',
                'required' => true,
                '_validar' => [
                    regla::OBLIGATORIO,
                    regla::TIPO_DATE => [
                        'format' => 'Y-m-d' 
                    ],
                ],
            ],
        ];
        
		return [
            'EncuestaResumen' => $resumen,
            'EncuestaResumenPregunta' => $resumen_pregunta,
            'EncuestaPregunta' => $ep,
            'EncuestaPreguntaRespuesta' => $epr,
            'EncuestaPreguntaRespuestaEleccion' => $epre,
            'Habilitacion' => $habilitacion,
            'Formulario' => $formulario,
            'NuevaHabilitacion' => $nueva_habilitacion,
            'HabilitacionPost' => $habilitacionPost,
            'Estilo' => $estilo,
            'FormularioTerminado' => $formulario_terminado,
            'URLHabilitacion' => $url_habilitacion,
            'FormularioRespuestas' => $form_respuestas,
            'FormularioDetalle' => $formulario_detalle,
            'FormularioRespondidoEditar' => $formularioEditar
		];
	}
    
    protected function get_modelo($spec)
	{
		$spec_modelo = $this->_get_modelos();
		return $spec_modelo[$spec];
	}
	
	/**
	 * GET /habilitaciones/id
	 *
	 * 	Obtiene los datos de una habilitación
	 *
	 *	@param_query $unidad_gestion string [required] ID Unidad de Gestión
	 *        	
	 *	@response_type $Habilitacion
	 *	@summary Obtiene los datos de una habilitación
	 *        	
	 * 	@responses 200 {$ref:Habilitacion}
	 * 	@responses 404 La Unidad de Gestión o la habilitación no existe
	 */
	function get($id_habilitacion) {
		$data = $this->modelo->get ( $id_habilitacion );
		rest::response ()->get ( $data );
	}
    
    /**
	 * GET /habilitaciones/propiedades/estilos
	 *
	 * @notes Si se indica un ID de habilitación, devuelve el estilo utilizado en la habilitación. Si el ID toma el valor "propiedades", devuelve todos los estilos disponibles para las habilitaciones.
     * 
	 * @response_type Estilo
	 * @summary Retorna un listado de todos los estilos disponibles para las habilitaciones
	 *        	
	 * @responses 200 {$ref:Estilo}
     * @responses 404 No se encontró el recurso
     * @responses 400 Parámetro incorrecto
	 */
	function get_estilos_list($id_habilitacion)
    {
        $id = (int) $id_habilitacion;
        
        // Si el casteo falla, devuelve 0. Como el ID de habilitaciones es una secuencia, no puede ser nunca 0 y por eso es seguro preguntarse != 0
        if (is_int($id) && $id != 0) {
            $data = $this->modelo->get_estilo($id);
            rest::response()->get($data);
        } elseif ($id_habilitacion == 'propiedades') {
            $data = $this->modelo->get_estilos();
            rest::response()->get($data);
        } else {
            rest::response()->error_negocio(array('Parámetro incorrecto'));
        }
	}
	
	/**
	 * GET /habilitaciones
	 *
	 * Obtiene una lista de habilitaciones
	 *
	 * @param_query $unidad_gestion string [required] Unidad de Gestión
	 *        	
	 * @response_type Habilitacion
	 * @summary Obtiene una lista de habilitaciones
	 *        	
	 * @responses 200 array {"$ref": "Habilitacion"}
	 * @responses 404 La Unidad de Gestión o la habilitación no existe
	 */
	function get_list() {
		$datos = $this->modelo->get_list ();
		rest::response ()->get_list ( $datos );
	}
	
	/**
	 * PUT /habilitaciones/id
	 *
	 * @notes Modifica los datos de una habilitación.
	 *
	 * @param_query $unidad_gestion string [required] ID Unidad de Gestión
	 *        	
	 * @param_body $Habilitacion HabilitacionPost [required] Campos de la habilitación
	 *        	
	 * @summary Modifica los datos de una habilitación
	 *        	
	 * @responses 201 Exito- La habilitación se modificó con éxito
	 * @responses 400 Errores de validación
	 * @responses 404 La Unidad de Gestión no existe o la habilitación no existe
	 *        	
	 */
	function put($id_habilitacion) {
		$res = $this->modelo->put ( $id_habilitacion, rest::request ()->get_body_json () );
		rest::response ()->put ();
	}
	
	/**
	 * POST /habilitaciones
	 *
	 * Crea una habilitación
	 *
	 * @param_query $unidad_gestion string [required] ID Unidad de Gestión
	 * @param_body $Habilitacion HabilitacionPost [required] Campos de una habilitación.
	 *        	
	 * @summary Crea una habilitación con datos básicos
	 * @response_type Habilitacion
	 *        	
	 * @responses 201 {"$ref": "NuevaHabilitacion"}
	 * @responses 400 Errores de validación
	 * @responses 404 La Unidad de Gestion no existe
	 *        	
	 */
	function post_list() {
		$res = $this->modelo->post ( rest::request ()->get_body_json () );
		rest::response ()->post ( array (
				'habilitacion' => $res 
		) );
	}
	
	/**
	 * PUT /habilitaciones/id/formularios/id
	 *
	 * @notes Crea un formulario para una habilitación. El Formulario debe tener el atributo concepto
	 *
	 * @summary Crea un formulario para una habilitación y concepto dado
	 *
	 * @param_query $unidad_gestion string [required] ID Unidad de gestión
     * 
	 * @param_body $formulario Formulario [required] Datos del formulario con el detalle de encuestas y elementos
	 *        	
	 * @responses 204 El formulario se creó correctamente
	 * @responses 400 Errores de validación
	 * @responses 404 La habilitación o la Unidad de Gestión no existe
	 */
	function put_formularios($id_habilitacion, $id_formulario)
    {
		$this->modelo->put_formulario($id_habilitacion, $id_formulario, rest::request()->get_body_json());
		rest::response ()->put ();
	}
	
	/**
	 * GET /habilitaciones/id/formularios
	 *
	 * Obtiene una lista de los formularios en una habilitación
	 *
	 * @param_query $unidad_gestion string [required] ID Unidad de Gestión
	 *        	
	 * @summary Obtiene una lista de los formularios en una habilitación
	 *        	
	 * @responses 200 array {$ref: Formulario}
	 * @responses 404 No se encontró la habilitación o la Unidad de Gestión no existe
	 */
	function get_formularios_list($id_habilitacion)
    {
		$data = $this->modelo->get_formularios_list($id_habilitacion);
        
		rest::response()->get_list($data);
	}
	
	/**
	 * GET /habilitaciones/id/formularios/id
	 *
	 * Obtiene un formulario en una habilitación
	 *
	 * @param_query $unidad_gestion string [required] ID Unidad de Gestión
	 *        	
	 * @response_type Formulario
	 * @summary Obtiene un formulario en una habilitación
	 *        	
	 * @responses 204 {"$ref": "Formulario"}
	 * @responses 404 No se encontró la habilitación o la Unidad de Gestión no existe
	 */
	function get_formularios($id_habilitacion, $id_formulario)
    {
		$data = $this->modelo->get_formularios($id_habilitacion, $id_formulario);
        
		rest::response()->get($data);
	}
	
	/**
	 * GET /habilitaciones/id/formularios/id/encuestas/id/elementos/id/respuestas
	 *
	 * Obtiene el contenido de la encuesta indicando para cada pregunta el conjunto de respuestas obtenidas y la cantidad de veces que se eligió cada una.
	 *
	 * @param_query $unidad_gestion string [required] ID Unidad de Gestión
	 * @param_query $limite  integer  Limite para respuestas
	 *       	
	 * @response_type Respuestas
	 * @summary Obtiene el contenido de la encuesta indicando para cada pregunta el conjunto de respuestas obtenidas
	 *        	y la cantidad de veces que se eligió cada una.
	 *        	
	 * @responses 200 {"$ref": "EncuestaPregunta"}
	 * @responses 404 Recurso no encontrado
	 * @responses 400 Parámetros incorrectos
     * @responses 500 Error interno
	 */
	function get_formularios_encuestas_elementos_respuestas_list($id_habilitacion, $id_formulario, $id_encuesta, $id_elemento) 
    {
		$data = $this->modelo->get_formulario_encuesta_elemento_respuestas_detalle($id_habilitacion, $id_formulario, $id_encuesta, $id_elemento);
        
		rest::response()->get($data);
	}
	
	/**
	 * GET /habilitaciones/id/formularios/id/encuestas/id/elementos/id/bloque/id/pregunta/id/respuestas
	 *
	 * Obtiene el contenido de la encuesta indicando para una pregunta el conjunto de respuestas obtenidas y la cantidad de veces que se eligió cada una.
	 *
	 * @param_query $unidad_gestion string [required] ID Unidad de Gestión
	 * @param_query $limite  integer  Limite para respuestas
	 *
	 * @response_type Respuestas
	 * @summary Obtiene el contenido de la encuesta indicando para una pregunta el conjunto de respuestas obtenidas
	 *        	y la cantidad de veces que se eligió cada una.
	 *
	 * @responses 200 {"$ref": "EncuestaPregunta"}
	 * @responses 404 Recurso no encontrado
	 * @responses 400 Parámetros incorrectos
     * @responses 500 Error interno
	 */
	function get_formularios_encuestas_elementos_bloque_pregunta_respuestas_list($id_habilitacion, $id_formulario, $id_encuesta, $id_elemento,$id_bloque,$id_pregunta) {
		
		$data = $this->modelo->get_formulario_encuesta_elemento_respuestas_detalle ( $id_habilitacion, $id_formulario, $id_encuesta, $id_elemento ,$id_bloque,$id_pregunta);
		rest::response ()->get ( $data );
	}
	
	/**
	 * GET /habilitaciones/id/formularios/id/encuestas/id/elementos/id/bloque/id/pregunta/id/orden/id/respuestas
	 *
	 * Obtiene el contenido de la encuesta indicando para una pregunta el conjunto de respuestas obtenidas y la cantidad de veces que se eligió cada una.
	 *
	 * @param_query $unidad_gestion string [required] ID Unidad de Gestión
	 * @param_query $limite  integer  Limite para respuestas
	 *
	 * @response_type Respuestas
	 * @summary Obtiene el contenido de la encuesta indicando para una pregunta el conjunto de respuestas obtenidas
	 *        	y la cantidad de veces que se eligió cada una.
	 *
	 * @responses 200 {"$ref": "EncuestaPregunta"}
	 * @responses 404 Recurso no encontrado
	 * @responses 400 Parámetros incorrectos
     * @responses 500 Error interno
	 */
	function get_formularios_encuestas_elementos_bloque_pregunta_orden_respuestas_list($id_habilitacion, $id_formulario, $id_encuesta, $id_elemento,$id_bloque,$id_pregunta,$orden) {
	
		$data = $this->modelo->get_formulario_encuesta_elemento_respuestas_detalle ( $id_habilitacion, $id_formulario, $id_encuesta, $id_elemento ,$id_bloque,$id_pregunta,$orden);
		rest::response ()->get ( $data );
	}
	
	/**
	 * GET /habilitaciones/id/formularios/id/encuestas/id/elementos/id/resumen
	 *
	 * Obtiene el contenido de la encuesta indicando para cada pregunta
	 * la cantidad de opciones de respuesta disponibles y la cantidad de esas opciones que fueron elegidas
	 *
	 * @param_query $unidad_gestion string [required] ID Unidad de Gestión
	 *        	
	 * @response_type Respuestas
	 * @summary Obtiene el contenido de la encuesta indicando para cada pregunta
	 *        	la cantidad de opciones de respuesta disponibles y la cantidad de esas opciones que fueron elegidas.
	 *        	
	 * @responses 200 {"$ref": "EncuestaResumen"}
	 * @responses 404 Recurso no encontrado
	 * @responses 400 Parámetros incorrectos
     * @responses 500 Error interno
	 */
	function get_formularios_encuestas_elementos_resumen_list($id_habilitacion, $id_formulario, $id_encuesta, $id_elemento) 
    {
		$data = $this->modelo->get_formulario_encuesta_elemento_respuestas_resumen($id_habilitacion, $id_formulario, $id_encuesta, $id_elemento);
        
		rest::response ()->get($data);
	}
	
	/**
	 * GET /habilitaciones/id/formularios/id/respuestas
	 *
	 * @notes Obtiene las respuestas de un formulario en una habilitación
	 *
	 * @param_query $codigo_externo string [required] Código Externo
	 * @param_query $unidad_gestion string [required] Unidad de Gestión
	 *        	
	 * @summary Obtiene las respuestas de un formulario en una habilitación
	 *        	
	 * @responses 204 array {"$ref": "FormularioRespuestas"}
     * @responses 400 El sistema no existe o fue dado de baja
	 * @responses 404 No se encontró la habilitación
     * @responses 500 Error interno
	 */
	 function get_formulario_respuestas_list($id_habilitacion, $id_formulario) 
     {
	    $data = $this->modelo->get_formulario_respuestas($id_habilitacion, $id_formulario);
        
        $data = rest_hidratador::hidratar($this->get_modelo('FormularioRespuestas'), $data);
        
	    rest::response()->get($data);
	 }
     
     /**
	 * GET /habilitaciones/id/formularios/id/respondido
	 *
	 * @notes Obtiene fechas de respuesta de un formulario en una habilitación
	 *
	 * @param_query $codigo_externo string [required] Código Externo
	 * @param_query $unidad_gestion string [required] Unidad de Gestión
	 *        	
	 * @summary Obtiene fechas de respuesta de un formulario en una habilitación
	 *        	
	 * @responses 200 {"$ref": "FormularioTerminado"}
     * @responses 400 El sistema no existe o fue dado de baja
	 * @responses 404 No se encontró el recurso
     * @responses 500 Error interno
	 */
	function get_formulario_respondido_list($id_habilitacion, $id_formulario) 
    {
	    $data = $this->modelo->get_formulario_respondido($id_habilitacion, $id_formulario);
        
        if (!$data) {
			return rest::response()->not_found();
		}
        
        $respuesta = rest_hidratador::hidratar_fila($this->get_modelo('FormularioTerminado'), $data);
        
	    rest::response()->get($respuesta);
	}

	/**
	 * PUT /habilitaciones/id/formularios/masivo
	 *
	 * @notes Crea un conjunto de formularios para una habilitación. Se procesan en orden e individualmente.
	 * En caso de errores se retorna un arreglo con la descripcion según el indice *
	 *
	 * @summary Crear formularios masivamente
	 *
	 * @param_query $unidad_gestion string [required] ID Unidad de gestión
	 * @param_body $formulario Formulario [required] Arreglo de Formulario con el detalle de encuestas y elementos
	 *        	
	 * @responses 204 Los formularios se crearon correctamente
	 * @responses 400 Errores de validación. Al menos un formulario fallo, se adjunta detalle
	 * @responses 404 La habilitación o la Unidad de Gestión no existe 
	 */
	function put_formularios_list__masivo($id_habilitacion) 
    {
		$res = $this->modelo->put_formularios_masivo($id_habilitacion, rest::request()->get_body_json());
        
		if (empty($res)) {
			rest::response()->put();
		} else {
			rest::response ()->error_negocio (['errores' => $res]);
		}
	}
	
	/**
	 * DELETE /habilitacion/id/formularios/id
	 *
	 * Eliminar un formulario de una habilitación
	 *
	 * @param_query $unidad_gestion string [required] Unidad de Gestión
	 *        	
	 * @summary Elimina el formulario si existe
	 *        	
	 * @responses 204 El Formulario se elimino correctamente
	 * @responses 400 La Unidad de Gestión/Habilitación/Formulario no existe
	 *        	
	 */
	function delete_formulario($id_habilitacion, $id_formulario) {
		$this->modelo->delete_formulario ( $id_habilitacion, $id_formulario );
		rest::response ()->delete ();
	}
    
    /**
     * GET /habilitacion/id/url
     * 
     * @summary Obtiene un listado de URLs de acceso para responder encuestas.
     * @notes La URL se construye dependiendo de como se configura la habilitación y los parámetros de configuración.
     * 
     * @param_query $documento_numero string [required] Número de documento del encuestado
     * @param_query $unidad_gestion string [required] Unidad de gestión
     * @param_query $formulario_habilitado integer Formulario habilitado
     * @param_query $requiere_login integer Requiere que el encuestado inicie sesión con usuario y contraseña (1 predeterminado | 0)
     * @param_query $acceso_directo integer Redirige a responder la encuesta directamente (1 | 0 predeterminado)
     * 
     * @responses 200 Éxito
	 * @responses 400 Parámetros incorrectos
     * @responses 404 El recurso no existe
     */
    function get_url_list($id_habilitacion)
    {
        $data = $this->modelo->get_url($id_habilitacion);
        
        if (!$data) {
			return rest::response()->not_found();
		}
        
        $respuesta = rest_hidratador::hidratar($this->get_modelo('URLHabilitacion'), $data);
     
        rest::response()->get($respuesta);
    }
    
}