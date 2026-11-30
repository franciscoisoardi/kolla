<?php

namespace SIU\Kolla\php\rest\v1\unidad_gestion;

use SIUToba\rest\lib\rest_validador as regla;
use SIUToba\rest\rest;
use SIUToba\rest\lib\modelable;
use SIU\Kolla\php\rest\v1\modelos\rest_unidad_gestion;

class recurso_unidad_gestion implements modelable 
{
	
	/**
	 * @var rest_unidad_gestion
	 */
	protected $modelo;
    
	function __construct() 
    {
		$this->modelo = \kolla::rest(rest_unidad_gestion::class, true);
	}
	
	public static function _get_modelos()
    {
		$unidad_gestion = [
            'unidad_gestion' => [
                'type' => 'string',
                '_validar' =>[
                        regla::OBLIGATORIO
                ]
            ],
            'nombre' => [
                'type' => 'string',
                '_validar' =>[
                        regla::OBLIGATORIO
                ]
            ],
				
		];
	
		return ['UnidadGestion' => $unidad_gestion];
	}
	
	/**
	 * GET /unidad_gestion
	 *
	 * @notes Retorna un listado de todas las unidades de gestion 
	 *
	 * @summary Retorna un listado de todas las unidades de gestion 
	 * @response_type UnidadGestion
	 *
     * @responses 200 array {"$ref": "UnidadGestion"}
     * @responses 400 El sistema no existe o fue dado de baja
     * @responses 500 Error interno
	 */	
	public function get_list()
	{
		$datos = $this->modelo->get_list();
        
		rest::response()->get_list($datos);
	}
	
	/**
	 * GET /unidad_gestion/id
	 *
	 * @notes Devuelve los datos de una unidad de gestión
	 *
	 * @summary Devuelve los datos de una unidad de gestión
	 * @response_type UnidadGestion
	 *
	 * @responses 200 {"$ref": "UnidadGestion"}
	 * @responses 400 El sistema no existe o fue dado de baja
     * @responses 404 El recurso no existe
     * @responses 500 Error interno
	 */
	function get($id_unidad) 
    {
		$datos = $this->modelo->get($id_unidad);
        
		rest::response()->get($datos);
	}
}