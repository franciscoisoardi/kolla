<?php
class ci_lista_pendientes extends ci_navegacion
{	
    protected $id_usuario;
    protected $datos_cuadro;
    protected $filas_con_limite = [];
    
    //-----------------------------------------------------------------------------------
    //---- Configuraciones --------------------------------------------------------------
	//-----------------------------------------------------------------------------------
    
	function conf()
	{
        $this->id_usuario   = toba::usuario()->get_id();
        $this->datos_cuadro = $this->dep('cuadro')->get_datos();
        
        // Acá me aseguro de que esto se elimine porque ya no se usa
        toba::memoria()->eliminar_dato('kolla_token_jwt');
	}
    
    //------------------------------------------------------------------------------------
	//---- PANTALLA SELECCION ------------------------------------------------------------
	//------------------------------------------------------------------------------------
    
    //---- filtro -----------------------------------------------------------------------
	
	function conf__filtro(toba_ei_filtro $filtro)
	{
        $filtro->columna('vigente')->set_condicion_fija('es_igual_a', true);
        
		if (isset($this->s__filtro)) {
			$filtro->set_datos($this->s__filtro);
		}
	}

	function evt__filtro__filtrar($datos)
	{
		$this->s__filtro = $datos;
	}

	function evt__filtro__cancelar()
	{
		unset($this->s__filtro);
	}
    
	//---- cuadro -----------------------------------------------------------------------
	
	function conf__cuadro(toba_ei_cuadro $cuadro) 
	{
		$vigente = isset($this->s__filtro) ? $this->s__filtro['vigente']['valor'] : true;
        $datos = toba::consulta_php('consultas_usuarios')->get_formularios_para_contestar($this->id_usuario, $vigente);
        $cuadro->set_datos($datos);
            
        foreach ($datos as $i => $dato) {
            // La cantidad de respuestas totales registradas para la habilitación debe ser 
            // estrictamente menor al límite definido en sge_habilitacion.limite_global si este existe
            if ((isset($dato['limite_global']) && $dato['cant_global'] >= $dato['limite_global']) || 
            // la cantidad de respuestas registradas para el formulario habilitado debe ser estrictamente menor al límite definido en sge_formulario_habilitado.limite_respuestas si este existe 
            // y sge_habilitacion.limite_individual = 'S'
                ($dato['limite_individual'] == 'S' && isset($dato['limite_respuestas']) && $dato['cant_individual']>=$dato['limite_respuestas'])) {
                
                //CASOS:
                // TERMINADO == null => Nunca contesto y se llego al limite sin la respuesta del usuario
                // TERMINADO == N => Contesto, Guardo pero NO termino puede seguir
                // TERMINADO == S => Contesto y termino
                    
                //Si llego hasta aca es porque los limites se alcanzaron, pero tengo que verificar que dentro de las respuestas No 
                // este la del propio usuario.
                    
                if (!isset($dato['terminado'])) {
                    $this->filas_con_limite[] = $i;
                }
            }
        }
           
        /*
		 * En caso de que el usuario sea guest, directamente se elimina el evento para imprimir.
         * Lo que se hace es dejar sólo dicho evento para el momento en que el usuario finalice la encuesta.
		 */
		
		if (consultas_usuarios::es_guest_actual()) {
			$cuadro->eliminar_evento('pdf');
			$cuadro->eliminar_columnas(array('anonima'));
		}
        
        if (!$vigente) {
            $cuadro->eliminar_evento('seleccion');
        }
	}
	
	function conf_evt__cuadro__pdf(toba_evento_usuario $evento, $fila)
	{
        if ($this->datos_cuadro[$fila]['anonima'] == 'N') {
            $respondio = toba::consulta_php('consultas_usuarios')->ya_respondio($this->id_usuario, $this->datos_cuadro[$fila]['formulario']);
            
            if (!$respondio) {
                $evento->desactivar();
            } else {
                $evento->activar();
            }
        } else {
            $evento->desactivar();
        }
	}

    function conf_evt__cuadro__seleccion(toba_evento_usuario $evento, $fila)
	{
        $formulario = $this->datos_cuadro[$fila]['formulario'];
        $anonima    = $this->datos_cuadro[$fila]['anonima'] == 'N' ? false : true;
        $respondio  = toba::consulta_php('consultas_usuarios')->ya_respondio($this->id_usuario, $formulario, $anonima);
        
        if ($respondio) {
            $evento->desactivar();
        } else {
            $evento->activar();
        }
        
        //Control de alcance de de respuestas
        if(in_array($fila, $this->filas_con_limite)){
            $evento->desactivar();
        }
	}
    
    function conf_evt__cuadro__ver(toba_evento_usuario $evento, $fila)
	{
	    $formulario = $this->get_dato_fila($fila,'formulario');
	    $anonima    = $this->get_dato_fila($fila,'anonima') == 'N' ? false : true;
        $respondio  = toba::consulta_php('consultas_usuarios')->ya_respondio($this->id_usuario, $formulario, $anonima);
        
        if (!$respondio) {
            $evento->desactivar();
        } else {
            $evento->activar();
        }
	}

	//-----------------------------------------------------------------------------------
	//---- cuadro -----------------------------------------------------------------------
	//-----------------------------------------------------------------------------------

	function conf_evt__cuadro__info(toba_evento_usuario $evento, $fila)
	{
	    //Control de alcance de de respuestas
	    $formulario = $this->get_dato_fila($fila,'formulario');
	    $anonima    = $this->get_dato_fila($fila,'anonima') == 'N' ? false : true;
	    $respondio  = toba::consulta_php('consultas_usuarios')->ya_respondio($this->id_usuario, $formulario, $anonima);
	    if(!in_array($fila, $this->filas_con_limite) || $respondio){
	        $evento->anular();
	        return;
	    }
	    $evento->set_msg_ayuda("Se alcanzó el límite de respuestas.");
	}
	
	/******************FACTORIZACIÓN*******************************/
	//TODO ver la manera que factorizar la consultas a la BD en todos los eventos
	private function get_dato_fila($fila,$atributo){
	    
	    return $this->datos_cuadro[$fila][$atributo];
	}

}
?>