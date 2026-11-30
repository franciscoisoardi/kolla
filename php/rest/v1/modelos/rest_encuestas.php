<?php

namespace SIU\Kolla\php\rest\v1\modelos;

use SIUToba\rest\rest;
use SIUToba\rest\lib\rest_error;
use SIUToba\rest\lib\rest_filtro_sql;
use SIUToba\rest\lib\rest_hidratador;
use SIUToba\rest\lib\rest_validador;
use SIU\Kolla\php\rest\v1\encuestas\recurso_encuestas;
use SIU\Kolla\php\rest\v1\modelos\rest_base;

class rest_encuestas extends rest_base 
{
    /**
     * @var co_encuestas
     */
    protected $modelo;
    
    function __construct()
    {
        $this->modelo = \kolla::co('co_encuestas');
    }
    
    protected function get_modelo($nombre)
	{
		$modelos = recurso_encuestas::_get_modelos();
		return $modelos[$nombre];
	}    
    
    //MOVIDO DE recurso_encuestas tal como estaba para no introducir cambios a lo existente
    public function get_list()
    {
        $filtro = new rest_filtro_sql();
		$this->filtrar_ug($filtro);
		$this->_get_sistema();
		$filtro->agregar_campo_flag('activas', 'estado = "A"', 'estado = B');

		$sql = "SELECT
					encuesta,
					nombre,
					estado,
					descripcion,
					texto_preliminar
				FROM sge_encuesta_atributo
				WHERE
				{$filtro->get_sql_where()}
				{$filtro->get_sql_limit()}
				{$filtro->get_sql_order_by('+encuesta')}
				";
		$datos = \kolla_db::consultar($sql);
        return $datos;
    }
    
    function get($id_encuesta) 
    {
        $this->_get_sistema();
        
        $encuesta = $this->validar_encuesta($id_encuesta);
        
        $datos = rest_hidratador::hidratar_fila($this->get_modelo('EncuestaSD'), $encuesta);
        
        $id_encuesta = \toba::db()->quote($id_encuesta);

		$sql = "SELECT  sge_bloque.nombre AS bloque_nombre,
                        sge_pregunta.pregunta AS pregunta,
                        sge_pregunta.nombre AS pregunta_nombre,
                        sge_componente_pregunta.componente AS componente,
                        sge_encuesta_definicion.obligatoria AS obligatoria,
                        sge_encuesta_definicion.encuesta_definicion AS encuesta_definicion
				FROM	sge_encuesta_definicion
						JOIN sge_pregunta ON sge_encuesta_definicion.pregunta = sge_pregunta.pregunta
						JOIN sge_bloque ON sge_encuesta_definicion.bloque = sge_bloque.bloque
						JOIN sge_componente_pregunta ON sge_componente_pregunta.numero = sge_pregunta.componente_numero
				WHERE	sge_encuesta_definicion.encuesta = $id_encuesta
				ORDER BY
                        sge_bloque.orden,
                        sge_encuesta_definicion.orden";
		
		$preguntas = \kolla_db::consultar($sql);
        
		$datos['preguntas'] = $preguntas;
		
        return $datos;
    }


    function get_bloques_list($id_encuesta) 
    {
        $this->_get_sistema();
        
        $encuesta = $this->validar_encuesta($id_encuesta);
        
        $ug = $this->_get_ug();
        
        $encuesta = rest_hidratador::hidratar_fila($this->get_modelo('EncuestaSD'), $encuesta);
        
        $bloques  = $this->modelo->get_bloques($id_encuesta, $ug);
        
        $encuesta['detalle'] = rest_hidratador::hidratar($this->get_modelo('BloqueSD'), $bloques);
        
        return $encuesta;
    }
    
    /**
     * Retorna un listado de preguntas que se encuentran en un dado bloque para una dada encuesta.
     * 
     * @param string $id_encuesta
     * @param string $id_bloque
     */
    public function get_bloques_preguntas_list($id_encuesta, $id_bloque) 
    {    
        $this->_get_sistema();
        
        $encuesta = $this->validar_encuesta($id_encuesta);
        $bloque   = $this->validar_bloque($id_encuesta, $id_bloque);
        
        $ug = $this->_get_ug();
        
        $preguntas = $this->modelo->get_bloques_preguntas($id_encuesta, $id_bloque, $ug);
        
        $bloque = rest_hidratador::hidratar_fila($this->get_modelo('BloqueSD'), $bloque);
        
        $bloque['detalle'] = rest_hidratador::hidratar($this->get_modelo('PreguntaSD'), $preguntas);
        
        $encuesta = rest_hidratador::hidratar_fila($this->get_modelo('EncuestaSD'), $encuesta);
        
        $encuesta['detalle'] = $bloque;
        
        return $encuesta;
    }
    
    public function get_bloques_preguntas_respuestas_list($id_encuesta, $id_bloque, $id_pregunta) 
    {
        $this->_get_sistema();
        
        $encuesta = $this->validar_encuesta($id_encuesta);
        $bloque   = $this->validar_bloque($id_encuesta, $id_bloque);
        $pregunta = $this->validar_pregunta($id_encuesta, $id_bloque, $id_pregunta);
        
        $ug = $this->_get_ug();
        
        $respuestas = $this->modelo->get_bloques_preguntas_respuestas($pregunta);
        
        $pregunta = rest_hidratador::hidratar_fila($this->get_modelo('PreguntasBloque'), $pregunta);
        $pregunta['detalle'] = rest_hidratador::hidratar($this->get_modelo('Respuesta'), $respuestas);
        
        $bloque = rest_hidratador::hidratar_fila($this->get_modelo('BloqueSD'), $bloque);
        $bloque['detalle'] = $pregunta;
        
        $encuesta = rest_hidratador::hidratar_fila($this->get_modelo('EncuestaSD'), $encuesta);
        $encuesta['detalle'] = $bloque;
                
        return $encuesta;
    }    
    
    /**
     * Valida que la encuesta pertenezca a la la ug pasada por parámetro en el ws
     * 
     * @param integer $encuesta
     * @return array
     * @throws rest_error
     */
	protected function validar_encuesta($encuesta)
	{
        if (!rest_validador::validar_campo($encuesta, rest_validador::TIPO_INT)) {
            throw new rest_error(400, "La encuesta $encuesta no es valida");
        }
        
        $ug = \kolla_db::quote($this->_get_ug());
        
		$sql = "SELECT  encuesta,
                        nombre AS encuesta_nombre,
                        estado,
                        descripcion AS encuesta_descripcion,
                        texto_preliminar,
                        implementada,
                        unidad_gestion
				FROM    sge_encuesta_atributo
				WHERE       encuesta = $encuesta
                        AND unidad_gestion = $ug";

		$res = \kolla_db::consultar_fila($sql);

		if (!$res) {
			throw new rest_error(400, "La encuesta $encuesta no existe");
		}
		if ($res['estado'] != 'A') {
			throw new rest_error(400, "La encuesta $encuesta no está activa");
		}	
		
		return $res;
	}
	
	/**
	 * Valida la existencia de un determinado bloque dentro de una encuesta de la ug pasada por parámetros en el ws.
	 * 
	 * @param integer $encuesta
	 * @param integer $bloque
     * 
     * @return array
     * @throws rest_error
	 */
	protected function validar_bloque($encuesta, $bloque)
	{
        if (!rest_validador::validar_campo($bloque, rest_validador::TIPO_INT)) {
            throw new rest_error(400, "El bloque $bloque no es valido");
        }
		
		$ug = \kolla_db::quote($this->_get_ug());
        
        $sql = "SELECT  sge_bloque.bloque,
                        sge_bloque.nombre AS bloque_nombre,
                        sge_bloque.descripcion AS bloque_descripcion,
                        sge_bloque.orden AS bloque_orden
                FROM	sge_bloque
                WHERE	EXISTS(
                            SELECT  1
                            FROM    sge_encuesta_definicion 
                                    JOIN sge_encuesta_atributo ON sge_encuesta_definicion.encuesta = sge_encuesta_atributo.encuesta
                            WHERE       sge_encuesta_definicion.bloque = sge_bloque.bloque 
                                    AND sge_encuesta_atributo.encuesta = $encuesta
                                    AND sge_encuesta_atributo.unidad_gestion = $ug)
                        AND sge_bloque.bloque = $bloque";
		
		$res = \kolla_db::consultar_fila($sql);
        
		if (!$res) {
			throw new rest_error(400, "El bloque $bloque no existe dentro de la encuesta $encuesta");
		}
        
        return $res;
	}
	
	/**
	 * Realiza la validacion sobre la existencia de la pregunta dentro del bloque en
	 * una dada encuesta.
	 * 
	 * @param int $idencuesta
	 * @param int $idbloque
	 * @param int $idpregunta
	 * @throws rest_error valor incorrecto en la variable de la preunta o la pregunta no existe
	 */
	function validar_pregunta($encuesta, $bloque, $pregunta)
	{
        if (!rest_validador::validar_campo($pregunta, rest_validador::TIPO_INT)) {
            throw new rest_error(400, "La pregunta $pregunta no es valida");
        }
		
		$ug = \kolla_db::quote($this->_get_ug());
        
		$sql = "SELECT  sge_bloque.nombre AS bloque_nombre,
                        sge_pregunta.nombre AS pregunta_nombre,
                        sge_componente_pregunta.componente,
                        sge_encuesta_definicion.obligatoria,
                        sge_pregunta.pregunta,
                        sge_componente_pregunta.tipo,
                        sge_pregunta.tabla_asociada,
                        sge_pregunta.tabla_asociada_codigo,
                        sge_pregunta.tabla_asociada_descripcion,
                        sge_pregunta.tabla_asociada_orden_campo,
                        sge_pregunta.tabla_asociada_orden_tipo
				FROM    sge_pregunta
                        JOIN sge_componente_pregunta ON sge_componente_pregunta.numero = sge_pregunta.componente_numero
                        JOIN sge_encuesta_definicion ON sge_encuesta_definicion.pregunta = sge_pregunta.pregunta
                        JOIN sge_encuesta_atributo ON sge_encuesta_definicion.encuesta = sge_encuesta_atributo.encuesta
                        JOIN sge_bloque ON sge_bloque.bloque = sge_encuesta_definicion.bloque
				WHERE       sge_encuesta_definicion.encuesta = $encuesta
                        AND	sge_encuesta_definicion.bloque = $bloque
                        AND	sge_encuesta_definicion.pregunta = $pregunta
                        AND sge_encuesta_atributo.unidad_gestion = $ug
				";
		
		$res = \kolla_db::consultar_fila($sql);
        
		if (!$res) {
			throw new rest_error(400, "La pregunta $pregunta no existe dentro del bloque $bloque");
		}
        
        return $res;
	}
}