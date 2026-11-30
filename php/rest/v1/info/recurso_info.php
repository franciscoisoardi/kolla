<?php

namespace SIU\Kolla\php\rest\v1\info;

use SIUToba\rest\rest;
use SIUToba\rest\lib\modelable;
use SIUToba\rest\lib\rest_error_interno;

class recurso_info implements modelable 
{

    public static function _get_modelos()
    {
        return array('info' => [
            'version'     => array('type' => 'string'),
            'api_version' => array('type' => 'string'),
            'api_major'   => array('type' => 'string'),
            'api_minor'   => array('type' => 'string')
        ]);
    }

   /**
    * Devuelve información acerca de la API
    *
    * @responses 200 {$ref:info} OK
    */
    public function get_list()
    {
        $version = rest::app()->config('version');
        $api = rest::app()->config('api_version');
        $api_major = rest::app()->config('api_major');
        $api_minor = rest::app()->config('api_minor');

        if (is_null($version) || is_null($api) || is_null($api_major) || is_null($api_minor)) {
            rest::response()->error_negocio(['La información solicitada no esta disponible'], 500);
        } else {
            $datos = array( 'nombre'      => 'SIU-Kolla',
                            'version'     => $version,
                            'api_version' => $api,
                            'api_major'   => $api_major,
                            'api_minor'   => $api_minor);
            rest::response()->get_list(array($datos));
        }
    }

}
