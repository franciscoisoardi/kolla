<?php

class url_encuestas
{
    const param_habilitacion = 'h';
    const param_token = 't';
    const param_op_toba = 'ai=kolla||40000112&tm=1';

    /**
     * @param type $password el password provisto en la habilitacion
     * @param type $id_hab el id de la habilitacion
     * @param type $id_form el formulario a responder
     * @param type $cod_externo identificación del encuestado
     * @return type el token para concatenar a la direccion base provista en la habilitacion.
     */
    static function get_token_seguridad($password, $id_hab, $id_form, $cod_externo, $accion=null, $cod_recuperacion=null, $hash_validacion=null)
    {
        $s = "$id_hab|$id_form|$cod_externo";

        if (isset($accion)) {
            $s .= "|$accion";
        }

        if (isset($cod_recuperacion)) {
            $s .= "|$cod_recuperacion";
        }

        if ( isset($hash_validacion) ) {
            $s .= "|$hash_validacion";
        }

        $token = self::encriptar_kolla($s, $password);

        return urlencode($token);
    }
	
    static function decodificar_token_seguridad($token, $password)
    {
        $key = $password;
        $t = $token;
        $s = self::desencriptar_kolla($t, $key);

        $datos = explode('|', $s);
        $res = [];
        
        if (count($datos) < 3) { // Mínimo deben ser estos 3 parámetros
            $res['habilitacion']     = -1;
            $res['formulario']       = -1;
            $res['codigo_externo']   = '';
        } else {
            $res['habilitacion']        = $datos[0];
            $res['formulario']          = $datos[1];
            $res['codigo_externo']      = $datos[2];
            $res['accion']              = isset($datos[3]) ? $datos[3] : null;
            $res['codigo_recuperacion'] = isset($datos[4]) ? $datos[4] : null;
            $res['hash_validacion'] = isset($datos[5]) ? $datos[5] : null;
        }
        
        return $res;
    }
    
    ////////////////////PARA LAS RESPUESTAS///////////////////////

    static function get_token_callback_js($id_hab, $cui, $formulario, $password)
    {
        $clave = "$id_hab|$formulario|$cui";
        $token = self::encriptar_kolla($clave, $password);

        return  mb_convert_encoding(
                    $token,
                    'UTF-8',
                    'ISO-8859-1'
                );
    }
	
    static function decodificar_token_callback_js($token, $password)
    {
        $token = mb_convert_encoding($token, 'ISO-8859-1', 'UTF-8');

        $string = self::desencriptar_kolla($token, $password);
        $datos = explode('|', $string);
        $res = [];

        if (count($datos) != 3) { // Hago que no falle nunca
            $res['habilitacion'] = -1;
            $res['formulario'] = -1;
            $res['codigo_externo'] = '';
        } else {
            $res['habilitacion'] = $datos[0];
            $res['formulario'] = $datos[1];
            $res['codigo_externo'] = $datos[2];
        }

        return $res;
    }

    /**
     * Genera el password para la habilitación que se comparte con el sistma externo.
     * 
     * @param integer $habilitacion
     * @return string $hash
     */
    static function gen_password($habilitacion)	
    {
        $password = $habilitacion;
        $salt = rand();
        $hash = md5(md5($password . $salt) . $salt);

        return $hash;
    }
	
    /**
     * 
     * @param string $punto_acceso por ejemplo: http:localhost/kolla/3.2/aplicacion.php
     * @param int $habilitacion id_habilitacion
     * @param string $token_seguridad los parametros hasheados
     */
    static function gen_url($punto_acceso, $habilitacion, $token_seguridad)
    {	
        $url = $punto_acceso;
        $url .= '?'.self::param_op_toba;
        $url .= '&'.self::param_habilitacion.'='.$habilitacion;
        $url .= '&'.self::param_token.'='.$token_seguridad;

        return $url;
    }

    private static function desencriptar_kolla($data, $key)
    {
        $metodo = toba::proyecto()->get_parametro('proyecto', 'metodo_encriptacion_contrasenias', null, false);
        
        if (!isset($metodo) || $metodo == 'openssl') {
            return self::desencriptar_kolla_openssl($data, $key);
        }

        if ($metodo === 'mcrypt') {
            throw new toba_error("El método de encriptación 'mcrypt' ya no está soportado. Use 'openssl'.");
        }
    }
	
    private static function encriptar_kolla($data, $key)
    {
        $metodo = toba::proyecto()->get_parametro('proyecto', 'metodo_encriptacion_contrasenias', null, false);
        
        if (!isset($metodo) || $metodo == 'openssl') {
            return self::encriptar_kolla_openssl($data, $key);
        }
        
        if ($metodo === 'mcrypt') {
            throw new toba_error("El método de encriptación 'mcrypt' ya no está soportado. Use 'openssl'.");
        }
    }
    
    private static function desencriptar_kolla_openssl($data, $key, $method = 'AES-256-CBC')
    {
        $data = base64_decode($data);
        $ivSize = openssl_cipher_iv_length($method);
        $iv = substr($data, 0, $ivSize);
        $data = openssl_decrypt(substr($data, $ivSize), $method, $key, OPENSSL_RAW_DATA, $iv);

        return $data;
    }

    private static function encriptar_kolla_openssl($data, $key, $method = 'AES-256-CBC')
    {
        $ivSize = openssl_cipher_iv_length($method);
        $iv = openssl_random_pseudo_bytes($ivSize);
        $encrypted = openssl_encrypt($data, $method, $key, OPENSSL_RAW_DATA, $iv);

        // For storage/transmission, we simply concatenate the IV and cipher text
        $encrypted = base64_encode($iv . $encrypted);

        return $encrypted;
    }
    
}

?>