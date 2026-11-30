<?php

namespace SIU\Kolla\php\rest\v1\preguntas;

use SIUToba\rest\rest;
use SIUToba\rest\lib\rest_validador as regla;
use SIUToba\rest\lib\modelable;
use SIU\Kolla\php\rest\v1\modelos\rest_preguntas;

class recurso_preguntas implements modelable
{

    /**
     * @var rest_preguntas
     */
    protected $modelo;

    public static function _get_modelos()
    {    
        $respuesta = [
            'pregunta' => [
                'type' => 'integer'
            ],
            'pregunta_nombre' => [
                'type' => 'string'
            ],
            'componente_numero' => [
                'type' => 'integer'
            ],
            'componente' => [
                'type' => 'string'
            ],
            'opciones_multiples' => [
                'type' => 'string'
            ],
            'respuesta_codigo' => [
                'type' => 'integer'
            ],
            'valor_tabulado' => [
                'type' => 'string'
            ],
            'respuesta_orden' => [
                'type' => 'integer'
            ],
            'tabla_asociada' => [
                'type' => 'string'
            ],
            'tabla_asociada_codigo' => [
                'type' => 'string'
            ],
            'tabla_asociada_descripcion' => [
                'type' => 'string'
            ],	
		];
	
		return ['Respuestas' => $respuesta];
    }

    function __construct()
    {
        $this->modelo = \kolla::rest(rest_preguntas::class, true);
    }


    /**
     * GET /preguntas/{id}/respuestas
     * 
     * @summary Retorna las opciones de respuesta de una pregunta
     * 
     * @notes Retorna las opciones de respuesta de una pregunta
     *
     * @param_query $unidad_gestion string [required] ID Unidad de Gestión
     *
     * @responses 200 array {"$ref": "Respuestas"}
     * @responses 400 El sistema no existe o fue dado de baja
     * @responses 404 La Unidad de Gestión o la pregunta no existe
     * @responses 500 Error interno
     */
    function get_respuestas_list($id)
    {
        $datos = $this->modelo->get_respuestas_list($id);
        
        rest::response()->get($datos);
    }

}

