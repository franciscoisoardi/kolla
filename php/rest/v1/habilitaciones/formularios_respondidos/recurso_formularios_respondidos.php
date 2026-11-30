<?php

namespace SIU\Kolla\php\rest\v1\habilitaciones\formularios_respondidos;

use SIUToba\rest\rest;
use SIUToba\rest\lib\rest_error;
use SIUToba\rest\lib\modelable;
use SIUToba\rest\lib\rest_validador as regla;
use SIUToba\rest\lib\rest_hidratador;
use SIUToba\rest\lib\rest_error_interno;
use SIU\Kolla\php\rest\v1\modelos\rest_habilitaciones;

class recurso_formularios_respondidos implements modelable 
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

    public static function _get_modelos()
    {
        $formulario = [
            'fecha_terminado' => [
                'type' => 'string',
                'required' => true,
                '_validar' => [
                    regla::OBLIGATORIO,
                    regla::TIPO_DATE => [
                        'format' => 'Y-m-d' 
                    ],
                ],
            ],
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
        
        $formularioEditar = $formulario;
        
        unset($formularioEditar['fecha_terminado']);
        
        return [
            'FormularioRespondido' => $formulario,
            'FormularioRespondidoEditar' => $formularioEditar
        ];
    }

   /**
	 * Se consume en GET /habilitaciones/{id_habilitacion}/formularios-respondidos/{codigo_externo}
	 *
	 * @summary Devuelve datos de un formulario respondido en una habilitación
	 *
	 * @param_query $unidad_gestion string [required] ID unidad de gestión
	 *        	
	 * @responses 200 {"$ref": "FormularioRespondido"} OK
	 * @responses 400 Parámetros incorrectos
	 * @responses 404 La habilitación, la unidad de gestión o la respuesta no existe
     * @responses 500 Error interno
	 */
	/*function get($id_habilitacion, $codigo_externo)
    {
        if (!filter_var($id_habilitacion, FILTER_VALIDATE_INT)) {
            throw new rest_error(400, "El parámetro 'id_habilitacion' no es válido");
        }
        
        if (!regla::es_valido($codigo_externo, regla::TIPO_ALPHANUM)) {
            throw new rest_error(500, "El parámetro 'codigo_externo' no es válido");
        }
        
        $res = $this->modelo->get_formulario_respondido($id_habilitacion, $codigo_externo);
        
        rest::response()->get($res);
	}*/
    
    /**
	 * Se consume en PUT /habilitaciones/{id_habilitacion}/formularios-respondidos/{codigo_externo}
	 *
	 * @summary Modifica datos de un formulario respondido en una habilitación
	 *
	 * @param_query $unidad_gestion string [required] ID unidad de gestión
	 *        	
	 * @param_body $formulario FormularioRespondidoEditar [required] Campos disponibles para edición
	 *        	
	 * @responses 204 El formulario se modificó correctamente
	 * @responses 400 Parámetros incorrectos
	 * @responses 404 La unidad de gestión, la habilitación o el formulario no existe
     * @responses 500 Error interno
	 */
	function put($id_habilitacion, $codigo_externo)
    {
        if (!filter_var($id_habilitacion, FILTER_VALIDATE_INT)) {
            throw new rest_error(400, "El parámetro 'id_habilitacion' no es válido");
        }
        
        if (!regla::es_valido($codigo_externo, regla::TIPO_ALPHANUM)) {
            throw new rest_error(500, "El parámetro 'codigo_externo' no es válido");
        }
        
		$res = $this->modelo->put_formulario_respondido($id_habilitacion, $codigo_externo, rest::request()->get_body_json());
        
		rest::response()->put();
	}

}
