<?php

class anonimato_utils 
{	
    public static $default_digest = 'sha1';

    /**
     * Devuelve el hash del objeto con los datos que se guardaron en la base.
     * 
     * @param formulario $formulario Formulario tal y como fue a la base
     * @param string $digest Tipo de hash
     * 
     * @return string El hash
     */
    static function get_hash_formulario(formulario $formulario, string $digest = 'sha256')
    {
        return hash($digest, $formulario->to_string(), false);
    }

    /**
     * Recupera una encuesta en base al random y devuelve el hash.
     * Ojo que puede haber varios random iguales. Levanta el primero por ahora.
     * 
     * @param integer $id_respondido_formulario Identificador del formulario cabecera de la respuesta 
     * @return string El hash
     */
    static function get_hash_x_identificador_formulario($id_respondido_formulario)
    {
        // Recuperar planilla
        $encabezado = dao_encuestas::get_respondido_formulario($id_respondido_formulario);
        
        $planilla = catalogo::consultar('dao_encuestas', 'get_planilla_id', [$encabezado['formulario_habilitado']]);

        $formulario = new formulario($planilla, $id_respondido_formulario);
        
        return self::get_hash_formulario($formulario, $encabezado['version_digest']);	
    }	
	
	static function generar_random()
    {
		return mt_rand(0, hexdec('7fffffff'));
	}
}
