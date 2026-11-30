<?php

use SIU\JWT\Util;
use SIU\JWT\Decoder\SimetricDecoder;

class kolla_autenticacion_jwt extends toba_autenticacion implements toba_autenticable
{
    /**
	 * @param $id_usuario
	 * @param $clave
	 * @param $datos_iniciales Opcional
	 * @return boolean true si es posible autenticar
	 */
	function autenticar($id_usuario, $clave, $datos_iniciales=null)
    {
        $usuario = toba::memoria()->get_dato('kolla_token_jwt');
        
        if ($usuario && toba::instancia()->es_usuario_bloqueado($usuario)) {
            return false;
        }
        
        return $usuario;
    }

	function verificar_clave_vencida($id_usuario)
    {
        return false;
    }
    
    function verificar_logout()
	{
		
	}
    
    function validar_token()
    {
        $jwt = new kolla_jwt();
        
        try {
            $payload = $jwt->decode(toba::memoria()->get_parametro('token'));
            
            if (property_exists($payload, 'uid')) {
                $usuario = $payload->uid;
                toba::instancia()->get_info_usuario($usuario);
            }
        } catch (Firebase\JWT\ExpiredException $e) {
            toba::notificacion()->error('El enlace ya no es válido.');
            toba::logger()->error('Token expirado.');
        } catch (toba_error $e) {
            toba::notificacion()->error('Usuario incorrecto o inexistente');
            toba::logger()->error('Usuario incorrecto o inexistente');
        } finally {
            if (!isset($usuario)) {
                return false;
            }
        }

        return $usuario;
    }
    
}