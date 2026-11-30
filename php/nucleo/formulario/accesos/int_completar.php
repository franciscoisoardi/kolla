<?php

class int_completar
{
	public $datos_habilitacion;
	public $config;
    
	protected $habilitacion;
	protected $formulario_habilitado;
	protected $encuestado;
	protected $es_guest;
	protected $generar_cod_recuperacion;
	protected $usuario;
	protected $cuadro;
    protected $con_header = true;

    const cuadro_responder_por_encuestado = 45000011;
    
	function __construct($cuadro = null, $con_header = true)
	{
		$this->cuadro = $cuadro;
        $this->con_header = $con_header;
	}

    function get_habilitacion()
    {
        return $this->habilitacion;
    }

    function get_formulario()
    {
        return $this->formulario_habilitado;
    }

    function permite_respuesta_parcial()
    {
        return $this->datos_habilitacion['permite_respuesta_parcial'] == 'S';
    }

    function es_anonima()
    {
        return $this->datos_habilitacion['anonima'] == 'S';
    }

    function es_guest()
    {
        return $this->es_guest;
    }

    function es_responder_por_encuestado()
    {
        return $this->cuadro == self::cuadro_responder_por_encuestado;
    }

	//-----------------------------------------------------------------------------------
	//---- Configuraciones --------------------------------------------------------------
	//-----------------------------------------------------------------------------------

	function procesar()
	{
        try {
            $this->procesar_parametros_memoria();
            $this->configurar_usuario();
            $this->validar_y_cargar_formulario_habilitado();
            $this->generar_respuesta();
        } catch (Exception $e) {
            kolla::logger()->error($e->getTraceAsString());
            
            $vista = new error_vista($e->getMessage());
            $vista->generar_interface();
        }
	}

    protected function procesar_parametros_memoria()
	{
        kolla::logger()->debug('Procesar parámetros');

        if (toba::memoria()->existe_dato('kolla_token_jwt')) {
            $jwt = new kolla_jwt();
            
            try {
                $payload = $jwt->decode(toba::memoria()->get_dato('kolla_token_jwt'));
                
                // Si en el payload existen las propiedades que necesito
                if (property_exists($payload, 'habilitacion') && property_exists($payload, 'formulario_habilitado')) {
                    // Si el usuario puede contestar el form en cuestión
                    if (toba::consulta_php('consultas_usuarios')->puede_contestar_formulario(toba::usuario()->get_id(), $payload->habilitacion, $payload->formulario_habilitado)) {
                        $this->habilitacion = $payload->habilitacion;
                        $this->formulario_habilitado = $payload->formulario_habilitado;    
                    }
                }
            } catch (Firebase\JWT\ExpiredException $e) {
                toba::notificacion()->error('El enlace ya no es válido.');
                
                toba::logger()->error('Se intentó responder con un token expirado.');    
            } finally {
                if (!isset($this->habilitacion)) {
                    return ;
                }
            }
        } else {
            if ($this->con_header) {
                $fila = toba::memoria()->get_parametro('fila');

                if (isset($fila)) {
                    toba::memoria()->set_dato_operacion('fila_segura', $fila);
                } else {
                    $fila = toba::memoria()->get_dato_operacion('fila_segura');
                }

                $seleccion = toba_ei_cuadro::recuperar_clave_fila($this->cuadro, $fila);
            } else {
                $seleccion = toba::memoria()->get_dato_operacion('clave_fila');
            }
            
            $this->habilitacion = $seleccion['habilitacion'];
            $this->formulario_habilitado = $seleccion['formulario'];

            if (isset($seleccion['usuario_encuestado'])) {
                $this->usuario = $seleccion['usuario_encuestado']; // Se da solo en el caso de "Responder por encuestado"
            } else {
                $this->usuario = null;
            }    
        }

        // Si los parámetros no son correctos, volver a la pantalla de selección
        if (!isset($this->habilitacion) || !isset($this->formulario_habilitado)) {
            toba::vinculador()->navegar_a(null, '200000026', null);

            return;
        }
	}

    function validar_y_cargar_formulario_habilitado()
    {
        kolla::logger()->debug('Validar y cargar formulario');

        // Validación existencia de habilitación, formulario habilitado y vigencia
        $res = catalogo::consultar('dao_encuestas', 'get_datos_habilitacion', [$this->get_habilitacion()]);

        if (!$res) {
            $this->throw_error('[ERROR] No se encontraron encuestas habilitadas.');
        }
        
        $this->datos_habilitacion = $res;

        toba::memoria()->set_dato_operacion('kolla_habilitacion_descripcion', $this->datos_habilitacion['descripcion']);
    }

    function configurar_usuario()
    {
        kolla::logger()->debug('Configurar usuario');

        // Determinar el estado de la encuesta seleccionada para el encuestado
        $this->encuestado = consultas_usuarios::get_codigo_encuestado($this->get_usuario());
        $this->es_guest = consultas_usuarios::es_guest_actual();
    }

	private function throw_error($mje)
	{
		toba::notificacion()->agregar($mje, 'info');
        
		throw new toba_error_validacion($mje);
	}
    
	function get_usuario()
	{
		if (isset($this->usuario)) {
			return $this->usuario;
		} else {
			return toba::usuario()->get_id();
		}
	}
    
    function get_respondido_por()
    {
        if (isset($this->usuario)) { // Sólo se setea si se responde por encuestado
            return consultas_usuarios::get_codigo_encuestado(toba::usuario()->get_id());
        } else {
            return null;
        }
    }
    
    /**
     * Si está terminada y no tiene prórroga ó tiene prórroga y ya la completó
     * 
     * @param array $formulario
     * @return boolean
     */
    private function mostrar_comprobante($formulario)
    {
        if ($formulario['terminado'] == 'S' && !isset($formulario['prorroga_hasta']) || 
            isset($formulario['prorroga_hasta']) && (isset($formulario['respuesta_ampliada_terminada']) && $formulario['respuesta_ampliada_terminada'] == 'S')) {
            return true;
        } else {
            return false;
        }
    }
    
	private function generar_respuesta()
	{
        kolla::logger()->debug('Generar respuesta');

		$rf = $this->get_respondido_formulario($this->encuestado);
        
		$this->config = $this->crear_configuracion($rf['respondido_formulario']);
        
		$controlador = new formulario_controlador();
		$controlador->set_configuracion($this->config);
        
        // Fecha y hora dependiendo de si la habilitación es anónima o no
		$fecha = $this->es_anonima() ? $rf['fecha'] : $rf['fecha_hora'];
		
        // Datos para evaluar el envío del mail, y sus adjuntos
        $datos_adjunto = [
            'fecha' => $fecha,
            'es_anonima' => $this->es_anonima(),
            'responder_por_encuestado' => $this->es_responder_por_encuestado()
        ];
        
        $controlador->set_datos_adjunto($datos_adjunto);
                
		// Si ya se respondió se muestra nuevamente. El hash no se regenera y el código se obtiene si no es anónima.
		if ($this->mostrar_comprobante($rf)) {
			$comprobante = $this->crear_comprobante($rf['respondido_formulario'], $controlador->get_titulo_formulario(), $fecha);

			$comprobante->set_datos_recuperacion($this->get_random_existente(), null);
			$comprobante->set_plantilla_css($this->config->get_plantilla_css());
            
			$comprobante->generar_interface();
            
			return;
		}

        $this->control_limites();
        $this->control_vigencia($rf['prorroga_hasta']);
        
		$vista = new builder_internos();
        $vista->set_mostrar_header($this->con_header);
		$this->config->set_vista_builder($vista);
        
        // Se muestra por primera vez
		if ($controlador->procesar_request()) {
			$resp_formulario = $this->config->get_respondido_formulario();
            
			$_SESSION[$this->get_clave_session()] = $resp_formulario;
            
			$comprobante = $this->crear_comprobante($resp_formulario, $controlador->get_titulo_formulario(), $fecha);
            
			$comprobante->set_datos_recuperacion($controlador->get_random_guardado(), $controlador->get_hash());
			$comprobante->set_plantilla_css($this->config->get_plantilla_css());
            
            if ($this->es_responder_por_encuestado()) {
                if ($controlador->get_envio_ok()) {
                    $mensaje  = 'Se envió un mail automático al encuestado con el comprobante de encuesta respondida';
                    $mensaje .= $this->es_anonima() ? '.' : ' y la encuesta respondida.';
                    $comprobante->set_notificacion_mail_gestor($mensaje, true);
                } else {
                    $comprobante->set_notificacion_mail_gestor('No se pudo enviar el mail automático al encuestado, por favor revise la configuración del servidor de mail.', false);
                }
            }
            
			$comprobante->generar_interface();
            
			return;
		}
	}

    /**
     * Control de límites de respuestas
     */
    private function control_limites()
    {
        // Si no tiene configurado límites, evito consultar a la base
        if (!isset($this->datos_habilitacion['limite_global']) || $this->datos_habilitacion['limite_individual'] == 'N') {
            return ;
        }

        // Determino si ya se completo el cupo de respuestas para la habilitación
        if (toba::consulta_php('consultas_habilitaciones')->alcanzo_limites($this->get_habilitacion(), $this->get_formulario())) {
            throw new toba_error('Se ha alcanzado la cantidad máxima de respuestas permitidas para este formulario. No es posible registrar otra respuesta.');
        }
    }

    private function control_vigencia($prorroga_hasta)
    {
        $hoy = date('Y-m-d');

        $desde = $this->datos_habilitacion['fecha_desde'];
        $hasta = $this->datos_habilitacion['fecha_hasta'];

        // Si no está vigente o si tenía prórroga y venció
        if (!($desde <= $hoy && $hasta >= $hoy) || (isset($prorroga_hasta) && $prorroga_hasta < $hoy)) {
            toba::vinculador()->navegar_a(null, '200000026', null);
			return;
        }
    }

	private function get_respondido_formulario($encuestado)
	{
     	$datos = false;
     	
        if (!$this->es_guest()) {
          	$encuestado = kolla_db::quote($encuestado);
			$form_habilitado = kolla_db::quote($this->get_formulario());

			$sql = "
                SELECT
                    sre.respondido_formulario,
                    sre.terminado,
                    sre.fecha,
                    sre.fecha AS fecha_hora,
                    srf.prorroga_hasta,
                    srf.respuesta_ampliada_terminada
                FROM
                    sge_respondido_encuestado AS sre
                    LEFT OUTER JOIN sge_respondido_formulario AS srf ON sre.respondido_formulario = srf.respondido_formulario
                WHERE
                        encuestado = $encuestado
					AND	sre.formulario_habilitado = $form_habilitado";
            
			$datos = kolla_db::consultar_fila($sql);
        }
		
		if (!$datos) {
			$datos = [
                'respondido_formulario' => null,
                'terminado' => 'N',
                'fecha' => date('Y-m-d'),
                'fecha_hora' => date('Y-m-d H:i:s'),
                'prorroga_hasta' => null,
                'respuesta_ampliada_terminada' => null
            ];
		} else if ($this->es_anonima()) {
            $datos['terminado'] = 'S';
		}
        
        $clave = $this->get_clave_session();
		
		if (isset($_SESSION[$clave]) && is_null($datos['respondido_formulario'])) {
     		$datos['respondido_formulario'] = $_SESSION[$clave];
     		$datos['terminado'] = 'S';
     	}
        
		return $datos;
	}
    
    private function get_clave_session()
    {
        return "{$this->get_usuario()}_{$this->get_formulario()}_codigo";
    }
	
	/**
	 * @param $respondido_formulario
	 * @return formulario_controlador_config
	 */
	protected function crear_configuracion($respondido_formulario)
	{
		$url = toba::vinculador()->get_url();

		$config = new formulario_controlador_config($this->get_formulario(), $respondido_formulario);
		$config->set_datos_habilitacion($this->datos_habilitacion);
		$config->set_url_post($url);
		$config->set_encuestado($this->encuestado);
        $config->set_respondido_por($this->get_respondido_por());
		$config->set_editable(true);
		$config->set_guest($this->es_guest());
        
		return $config;
	}

	private function crear_comprobante($respondido_formulario, $titulo, $fecha)
	{
        $comprobante = new comprobante($respondido_formulario, $this->datos_habilitacion['comprobante'], $titulo, $fecha, $this->config->get_url_post(), $this->get_formulario());
        
        if ($this->es_guest()) {
			$comprobante->set_modo_interno_guest();
		} else {
			$comprobante->set_modo_interno($this->get_usuario());
		}
        
		return $comprobante;
	}

	private function get_random_existente()
	{
		if ($this->es_anonima() || $this->es_guest()) {
			return null;
		}
		
		$encuestado = kolla_db::quote($this->encuestado);
		
		$sql = "
            SELECT
                sge_respondido_formulario.codigo_recuperacion
            FROM
                sge_respondido_encuestado,
                sge_respondido_formulario
            WHERE
                    sge_respondido_encuestado.respondido_formulario = sge_respondido_formulario.respondido_formulario
				AND sge_respondido_encuestado.encuestado = $encuestado";
		
		$res = kolla_db::consultar_fila($sql);
        
        if ($res) {
            return $res['codigo_recuperacion'];
        } else {
            return null;
        }
	}
}

?>