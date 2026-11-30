<?php

use SIU\JWT\Util;
use SIU\JWT\Encoder\SimetricEncoder;
use SIU\JWT\Decoder\SimetricDecoder;

class kolla_jwt 
{
    protected $key_simetrica;
    
    function __construct()
    {
        $param = parametros::get_parametro('JWT', 'kolla_jwt_key_simetrica');
        
        if (!$param) {
            throw new toba_error('Falta definir el parámetro clave simétrica en Configuración > Parámetros');
        }
        
        $this->key_simetrica = $param['valor'];
    }
    
    function get_key()
    {
        return $this->key_simetrica;
    }
    
    function encode($payload)
    {
        $simetricEncoder = new SimetricEncoder(Util::ALG_HS256, $this->get_key(), $payload);

        $jwt = new Util();
        $jwt->setEncoder($simetricEncoder);

        return $jwt->encode();
    }
    
    function decode($token)
    {
        $simetric_decoder = new SimetricDecoder(Util::ALG_HS256, $this->get_key());
        
        $jwt = new Util();
        $jwt->setDecoder($simetric_decoder);
        
        return $jwt->decode($token);
    }
}
