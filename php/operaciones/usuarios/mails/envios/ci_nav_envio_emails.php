<?php

class ci_nav_envio_emails extends toba_ci
{
    protected $s__filtro;
	protected $s__form_mail;
    protected $s__path1;
    protected $s__path2;
    protected $s__path3;
	protected $s__enviados = array();
    protected $s__usuarios = array();
    protected $s__usuarios_asociados = array();
    protected $usuarios_seleccionados;
    protected $s__envios_anteriores  = array();
    
    //-----------------------------------------------------------------------------------
	//---- Configuraciones --------------------------------------------------------------
	//-----------------------------------------------------------------------------------
    
    function conf()
    {
        if ($this->pantalla()->existe_evento('cambiar_tab__anterior')) {
            // Para que el botón anterior se muestre siempre a la izquierda
            $this->pantalla()->evento('cambiar_tab__anterior')->set_estilo_css('pull-left');
        }
    }

    function conf__pant_seleccion(toba_ei_pantalla $pantalla)
	{
        $jwt_key = parametros::get_parametro('JWT', 'kolla_jwt_key_simetrica');
        
        if (!$jwt_key) {
            toba::notificacion()->warning('Falta definir el parámetro clave simétrica en Configuración > Parámetros. La clave es necesaria para el envío de enlaces encriptados.');
        }
        
		try {
			toba::instalacion()->get_datos_smtp();
		} catch (toba_error $e) {
			$pantalla->eliminar_evento('cambiar_tab__siguiente');
			toba::notificacion()->error('Necesita predeterminar una conexión SMTP en Configuración > Configuración de Mails.');
		}
	}
    
    function evt__pant_seleccion__salida()
	{
        if (empty($this->s__usuarios_asociados)) {
            throw new toba_error('Debe seleccionar al menos un usuario.');
        }
	}
    
    function conf__pant_mail(toba_ei_pantalla $pantalla)
	{
        $pantalla->evento('cambiar_tab__siguiente')->set_etiqueta('&Enviar mails');
        $pantalla->evento('cambiar_tab__siguiente')->set_estilo_css('glyphicon-envelope');
        $pantalla->evento('cambiar_tab__siguiente')->set_msg_confirmacion('Se enviarán mails con los datos especificados. ¿Desea continuar?');
        
        $pantalla->eliminar_evento('cambiar_tab__anterior');
    }
    
    function evt__pant_mail__salida()
	{
        if ($this->wizard_avanza()) {
            $this->enviar_mails();
        }
    }
    
    function conf__pant_resultados(toba_ei_pantalla $pantalla)
    {
        $pantalla->eliminar_evento('cambiar_tab__anterior');
    }
    
    //-----------------------------------------------------------------------------------
	//---- filtro -----------------------------------------------------------------------
	//-----------------------------------------------------------------------------------

	function conf__filtro(toba_ei_filtro $filtro)
	{
        $filtro->columna('unidad_gestion')->set_condicion_fija('es_igual_a', true);
        $filtro->columna('habilitacion')->set_condicion_fija('es_igual_a', true);
        $filtro->columna('apellidos')->set_condicion_fija('contiene', true);
        $filtro->columna('nombres')->set_condicion_fija('contiene', true);
        $filtro->columna('usuario')->set_condicion_fija('contiene', true);
        $filtro->columna('terminada')->set_condicion_fija('es_igual_a', true);
        
        if (isset($this->s__filtro)) {
            $filtro->set_datos($this->s__filtro);
        }
	}

	function evt__filtro__filtrar($datos)
	{
        $this->s__filtro = $datos;
        $this->validar_filtro();
	}

	function evt__filtro__cancelar()
	{
        unset($this->s__filtro);
	}
    
    function validar_filtro()
    {
        if (isset($this->s__filtro['unidad_gestion'])) {
            if (!isset($this->s__filtro['habilitacion'])) {
                throw new toba_error('Habilitación es obligatorio');
            }
        }
    }
    
    //-----------------------------------------------------------------------------------
	//---- Eventos ----------------------------------------------------------------------
	//-----------------------------------------------------------------------------------
    
    function evt__volver()
	{
        $this->cancelar();
        $this->set_pantalla('pant_seleccion');
	}
    
    function evt__volver_envios()
	{
        $this->set_pantalla('pant_envios');
	}
    
    //-----------------------------------------------------------------------------------
	//---- cuadro -----------------------------------------------------------------------
	//-----------------------------------------------------------------------------------
	
	function conf__cuadro(cuadro_seleccion_multiple $cuadro)
	{
        if (isset($this->s__filtro)) {
            $unidad_gestion = isset($this->s__filtro['unidad_gestion']) ? $this->s__filtro['unidad_gestion']['valor'] : null;
            $habilitacion   = isset($this->s__filtro['habilitacion']) ? $this->s__filtro['habilitacion']['valor'] : null;
            $formulario     = isset($this->s__filtro['formulario_habilitado']) ? $this->s__filtro['formulario_habilitado']['valor'] : null;
            $terminada      = isset($this->s__filtro['terminada']) ? $this->s__filtro['terminada']['valor'] : null;
            $apellidos      = isset($this->s__filtro['apellidos']) ? $this->s__filtro['apellidos']['valor'] : null;
            $nombres        = isset($this->s__filtro['nombres']) ? $this->s__filtro['nombres']['valor'] : null;
            $usuario        = isset($this->s__filtro['usuario']) ? $this->s__filtro['usuario']['valor'] : null;
            
            if (!isset($terminada)) {
                $cuadro->eliminar_columnas(array('terminada'));
            }
            
            // Se obtienen los usuarios filtrados y sin los asociados
            $encuestados = toba::consulta_php('consultas_usuarios')->get_encuestados_x_formulario($formulario, $habilitacion, $unidad_gestion, $terminada, $apellidos, $nombres, $usuario, null);
            
            $encuestados = rs_convertir_asociativo_matriz($encuestados, array('encuestado'));
            
            $this->s__usuarios = array_diff_key($encuestados, $this->s__usuarios_asociados);
            
            $cuadro->set_datos($this->s__usuarios);
        } else {
            $cuadro->set_eof_mensaje('Indique algún criterio de búsqueda (opcional) y luego presione filtrar.');
        }
        
        if (empty($cuadro->get_datos())) {
            $cuadro->eliminar_evento('agregar_todos');
            $cuadro->eliminar_evento('agregar_marcados');
        }
	}

	function evt__cuadro__seleccion_multiple($datos)
	{
        $this->usuarios_seleccionados = $datos;
	}

	function evt__cuadro__agregar_todos()
	{
        if (isset($this->s__usuarios)) {
            foreach ($this->s__usuarios as $key => $usuario) {
                if (!array_key_exists($key, $this->s__usuarios_asociados)) {
                    $this->s__usuarios_asociados[$key] = $usuario;
                    unset($this->s__usuarios);
                }
            }
        }
	}

	function evt__cuadro__agregar_marcados()
	{
        if (isset($this->usuarios_seleccionados)) {
            foreach ($this->usuarios_seleccionados as $usuario) {
                if (array_key_exists($usuario['encuestado'], $this->s__usuarios)) {
                    $this->s__usuarios_asociados[$usuario['encuestado']] = $this->s__usuarios[$usuario['encuestado']];
                    unset($this->s__usuarios[$usuario['encuestado']]);
                }
            }
        }
	}

    //-----------------------------------------------------------------------------------
	//---- cuadro_asociados -------------------------------------------------------------
	//-----------------------------------------------------------------------------------
	
	function conf__cuadro_asociados(cuadro_seleccion_multiple $cuadro)
	{
        $cuadro->set_eof_mensaje('No hay usuarios seleccionados');
        
        if (!empty($this->s__usuarios_asociados)) {
            $usuarios = $this->get_usuarios_asociados();
            $cuadro->set_datos($usuarios);
        }
        
        if (empty($cuadro->get_datos())) {
            $cuadro->eliminar_evento('quitar_marcados');
        }
	}

	function evt__cuadro_asociados__seleccion_multiple($datos)
	{
        $this->usuarios_asociados_seleccionados = $datos;
	}

	function evt__cuadro_asociados__quitar_marcados()
	{
        if (isset($this->usuarios_asociados_seleccionados)) {
            $usuarios_asociados_aplanado = kolla_arreglos::aplanar_matriz_sin_nulos($this->s__usuarios_asociados, 'encuestado');
            foreach ($this->usuarios_asociados_seleccionados as $usuario) {
                $indice = array_search($usuario['encuestado'] , $usuarios_asociados_aplanado);
                unset($this->s__usuarios_asociados[$indice]);
            }
        }
	}
    
    function get_usuarios_asociados()
    {
        return $this->s__usuarios_asociados;
    }
    
    //-----------------------------------------------------------------------------------
	//---- form_envios_anteriores -------------------------------------------------------
	//-----------------------------------------------------------------------------------
    
	function conf__form_envios_anteriores(toba_ei_formulario $form)
	{
        $form->set_descripcion('Si lo desea, seleccione un envío anterior para reutilizarlo.');
        $form->set_modo_descripcion(false);
        
        if (!empty($this->s__envios_anteriores)) {
            $form->set_datos($this->s__envios_anteriores);
        }
	}

	function evt__form_envios_anteriores__modificacion($datos)
	{
        $this->s__envios_anteriores = $datos;
        $param = array();
        
        if (isset($this->s__envios_anteriores['mail'])) {
            $param = array('mail' => $datos['mail']);
        } elseif (isset($this->s__envios_anteriores['mail_sin_habilitacion'])) {
            $param = array('mail' => $datos['mail_sin_habilitacion']);
        }
        
        if (!empty($param)) {
            $envio = current(toba::consulta_php('consultas_mgn')->get_envios_mail($param));
			$envio['parametros'] = $this->get_parametros();
            
            if (!isset($this->s__form_mail)) {
                $this->s__form_mail = [];
            }
            
            $this->s__form_mail = array_merge($envio, $this->s__form_mail);
		}
	}

    //-----------------------------------------------------------------------------------
	//---- form_mail --------------------------------------------------------------------
	//-----------------------------------------------------------------------------------

	function conf__form_mail(toba_ei_formulario $form)
	{
		if (isset($this->s__form_mail)) {
			$datos = $this->s__form_mail;
		} else {
            $datos               = array();
            $datos['contenido']  = $this->get_contenido();
            $datos['parametros'] = $this->get_parametros();
		}
        
        if (!$this->habilitacion_seleccionada()) {
            $form->ef('permite_login_automatico')->set_solo_lectura();
            $form->ef('generar_shorcut_encuesta')->set_solo_lectura();
        }
        
		$form->set_datos($datos);
	}

	function evt__form_mail__modificacion($datos)
	{
        $this->s__path1 = null;
        $this->s__path2 = null;
        $this->s__path3 = null;
		$this->s__form_mail = $datos;
        
        if (($this->permite_login_automatico() || $this->generar_shorcut_encuesta()) && stripos($datos['contenido'], '[link]') === false) {
            throw new toba_error('Indicó configuraciones adicionales relacionadas con el enlace a enviar pero no incluyó el parámetro [[link]] en el cuerpo.');
        }
        
        if (isset($datos['archivo1'])) {
            $this->s__path1 = toba::proyecto()->get_path_temp().'/'.$datos['archivo1']['name'];
            //Mover el archivo1 subido al servidor del directorio temporal PHP a uno propio.
            move_uploaded_file($datos['archivo1']['tmp_name'], $this->s__path1);
        }
        
        if (isset($datos['archivo2'])) {
            $this->s__path2 = toba::proyecto()->get_path_temp().'/'.$datos['archivo2']['name'];
            //Mover el archivo2 subido al servidor del directorio temporal PHP a uno propio.
            move_uploaded_file($datos['archivo2']['tmp_name'], $this->s__path2);
        }
        
        if (isset($datos['archivo3'])) {
            $this->s__path3 = toba::proyecto()->get_path_temp().'/'.$datos['archivo3']['name'];
            //Mover el archivo3 subido al servidor del directorio temporal PHP a uno propio.
            move_uploaded_file($datos['archivo3']['tmp_name'], $this->s__path3);
        }
	}
    
    //-----------------------------------------------------------------------------------
	//---- resultados -------------------------------------------------------------------
	//-----------------------------------------------------------------------------------
    
    function conf__resultados_envios(toba_ei_cuadro $cuadro)
    {
        $cuadro->set_datos($this->s__enviados);
    }
    
    //-----------------------------------------------------------------------------------
	//---- Auxiliares -------------------------------------------------------------------
	//-----------------------------------------------------------------------------------
    
    /**
     * Permite saber si en el filtro se seleccionó una habilitación. 
     * Esto me permite saber luego si es posible generar un enlace directo a una encuesta.
     * 
     * @return boolean
     */
    function habilitacion_seleccionada()
    {
        return isset($this->s__filtro['habilitacion']);
    }
    
    function permite_login_automatico()
    {
        return $this->s__form_mail['permite_login_automatico'];
    }
    
    function generar_shorcut_encuesta()
    {
        return $this->s__form_mail['generar_shorcut_encuesta'];
    }
    
    function cancelar()
    {
        unset($this->s__filtro);
        unset($this->s__form_mail);
        unset($this->s__enviados);
        unset($this->s__usuarios);
        unset($this->s__usuarios_asociados);
        unset($this->s__envios_anteriores);
        
        $this->relacion()->resetear();
    }
    
	private function relacion() 
	{
		return $this->dependencia('datos');
	}	

	private function tabla($id)
	{
		return $this->relacion()->tabla($id);
	}		
	
	protected function generar_hash($encuestado, $habilitacion)
	{
        $habilitacion = is_null($habilitacion) ? '' : $habilitacion;
		$cadena       = $encuestado.$habilitacion.sha1(uniqid(mt_rand(), true));
        
		return encriptar_con_sal($cadena, 'sha1', 1);
	}

	protected function regenerar_clave_encuestado($usuario)
	{
		$clave_plana = toba_usuario::generar_clave_aleatoria(8);

		toba_usuario::set_clave_usuario($clave_plana, $usuario);
        
		return $clave_plana;
	}
	
	function get_parametros()
	{
        return "[[link]], [[link_reestablecer]], [[usuario]], [[clave_usuario]], [[nombre]], [[tipo_doc]], [[nro_doc]]";
	}
	
	function get_contenido()
	{
		return "
			<p>Para responder la encuesta, visite el siguiente enlace e identifiquese utilizando los datos proporcionados.</p>
			<p><strong>Enlace</strong>: [[link]]<br>
			<strong>Usuario:</strong> [[usuario]]</p>
			<p>Si olvid&oacute; su contrase&ntilde;a puede reestablecerla utilizando el siguiente enlace [[link_reestablecer]]</p>
			";
	}
    
    function get_remitentes()
	{
		$path_ini_smtp = toba::nucleo()->toba_instalacion_dir().'/smtp.ini';
		if (!file_exists($path_ini_smtp)) {
			throw new toba_error("No existe el archivo '$path_ini_smtp'");
		}
        
		$ini = new toba_ini($path_ini_smtp);
		$entradas = $ini->get_entradas();
		$remitentes = array();
		
        foreach ($entradas as $clave => $entrada)
		{
			if (isset($entrada['from']) && isset($entrada['nombre_from'])) {
				$remitentes[] = array('from' => $clave, 'nombre_from' => $entrada['nombre_from'].' <'.$entrada['from'].'>');
			}
		}
		
		return $remitentes;
	}
    
    function enviar_mails()
	{
	    // Para medir el tiempo que emplea este script
        $start = microtime(true);

		if (isset($this->s__form_mail)) {
			$asunto			= $this->s__form_mail['asunto'];
			$cuerpo			= $this->s__form_mail['contenido'];
			$nombre			= $this->s__form_mail['nombre'];
            $fecha_envio    = date('Y-m-d');
			$hora_envio		= date('H:i:s');

            $mail = array(
                'nombre'		=>	$nombre,
                'asunto'		=>	$asunto,
                'contenido'		=>	$cuerpo,
                'fecha_envio'   =>	$fecha_envio,
                'hora_envio'	=>	$hora_envio
             );
            
            $this->tabla('mails')->set($mail);
            
			// Controlo si tengo que enviar pie de mail
			if ($this->s__form_mail['nota_al_pie'] == 'S') {
			    $separador_con_caracteres_idoneos = "<p>--------------------</p>";
			    $cuerpo = $cuerpo . $separador_con_caracteres_idoneos . $this->s__form_mail['nota_al_pie_contenido'];
            }
            
            // Enlaces predeterminados
            $server     = toba_http::get_protocolo() . toba_http::get_nombre_servidor();
			$link		= $server . toba::vinculador()->get_url(null, '2');
			$link_pass	= $server . toba::vinculador()->get_url(null, '45000010');
			
			// Se crea la clase mailer y se configura el mail
            $mail = new toba_mail_eficiente('', $asunto, '');
            $mail->set_configuracion_smtp($this->s__form_mail['from']);
            $mail->set_html(true);

            if (!is_null($this->s__path1)) {
                $mail->agregar_adjunto(basename($this->s__path1), $this->s__path1, 'base64');
            }

            if (!is_null($this->s__path2)) {
                $mail->agregar_adjunto(basename($this->s__path2), $this->s__path2, 'base64');
            }

            if (!is_null($this->s__path3)) {
                $mail->agregar_adjunto(basename($this->s__path3), $this->s__path3, 'base64');
            }

            $mail->configurar_nuevo_envio_masivo();
            
            if ($this->habilitacion_seleccionada()) {
                $habilitacion = kolla::co('consultas_habilitaciones')->get_habilitacion($this->get_habilitacion());
            }

            foreach ($this->get_usuarios_asociados() as $usuario) :
                if (array_key_exists($usuario['encuestado'], $this->s__enviados)) {
                    continue;
                }
                
                // Enviar una clave nueva al usuario
                if (stripos($cuerpo, '[clave_usuario]') !== false) {
                    $clave = $this->regenerar_clave_encuestado($usuario['usuario']);
                } else {
                    $clave = '';
                }

                try {
                    // Armar el contenido del mail
                    $parametros = $this->get_parametros();
                    $parametros = explode(', ', $parametros);

                    unset($parametros[0]); // Quito el parámetro link, más adelante veo como lo utilizo

                    $contenido = str_replace($parametros, array($link_pass, $usuario['usuario'], $clave, $usuario['nombre'], $usuario['doc_tipo'], $usuario['doc_numero']), $cuerpo);
                    
                    // Decido cuál va a ser el item al que debo ir
                    if ($this->habilitacion_seleccionada() && $this->generar_shorcut_encuesta()) {
                        $item = '200000032'; // Item de responder
                    } else {
                        $item = '2'; // Item de inicio
                    }
                    
                    $enviados    = 0;
                    $no_enviados = 0;
                    $log         = 'Enviado con éxito';

                    // Payload para JWT
                    $payload = [];

                    if ($this->generar_shorcut_encuesta()) { // Este flag me indica que tengo que enviar un mail por habilitacion/formulario
                        if ($this->permite_login_automatico()) {
                            $payload['uid'] = $usuario['usuario'];
                        }
                        $payload['habilitacion'] = $this->get_habilitacion();
                        $payload['exp']          = strtotime($habilitacion[0]['fecha_hasta'].' 23:59:59');

                        // Acá voy a generar un payload para el token
                        foreach ($this->get_formularios_habilitados() as $formulario) :
                            
                            $encuestados = rs_convertir_asociativo(toba::consulta_php('consultas_formularios')->get_encuestados_formulario_habilitado($formulario['formulario_habilitado']), array('encuestado'), 'encuestado');
                        
                            // Si el encuestado no pertenece al grupo/concepto
                            if (!in_array($usuario['encuestado'], $encuestados)) {
                                continue;
                            }
                            
                            $payload['formulario_habilitado'] = $formulario['formulario_habilitado'];

                            $token = $this->get_token($payload);
                            $link  = $server.toba::vinculador()->get_url(null, $item, array('token' => $token));

                            $mensaje = str_replace('[[link]]', $link, $contenido);
                            
                            if (toba::instalacion()->es_produccion()) {
                                $mail->envio_eficiente($usuario['email'], $mensaje);
                                $enviados++;
                            } else {
                                toba::logger()->debug($link);
                            }
                        endforeach;
                    } else {
                        $param = [];
                        
                        if ($this->permite_login_automatico()) {
                            $payload['uid'] = $usuario['usuario'];
                            $payload['exp'] = strtotime($habilitacion[0]['fecha_hasta'].' 23:59:59');
                            
                            $param['token'] = $this->get_token($payload);
                        }

                        $link = $server.toba::vinculador()->get_url(null, $item, $param);

                        $mensaje = str_replace('[[link]]', $link, $contenido);

                        if (toba::instalacion()->es_produccion()) {
                            $mail->envio_eficiente($usuario['email'], $mensaje);
                            $enviados++;
                        }
                    }

                    $usuario['estado'] = $log;
                } catch (Exception $e) {
                    $log = $e->getMessage();
                    $usuario['estado'] = $log;
                    toba::logger()->error($log);
                    $no_enviados++;
                }

                // Se guarda el log del envío de mail
                $log_envio = array(
                    'encuestado' => $usuario['encuestado'],
                    'mensaje'    => $log,
                    'hash'       => $this->generar_hash($usuario['encuestado'], $this->get_habilitacion())
                );
                
                $this->tabla('logs_envios')->nueva_fila($log_envio);

                // Guardo en el log lo enviado
                foreach ($this->get_formularios_habilitados() as $formulario) :
                    $mail_fh = [
                        'formulario_habilitado' => $formulario['formulario_habilitado'],
                        'encuestado'            => $usuario['encuestado']
                    ];
                    $this->tabla('mail_formulario_habilitado')->nueva_fila($mail_fh);
                endforeach;

                $this->s__enviados[$usuario['encuestado']] = $usuario;
            endforeach;

			$this->relacion()->sincronizar();

            if (!is_null($this->s__path1)) {
                unlink($this->s__path1);
            }

            if (!is_null($this->s__path2)) {
                unlink($this->s__path2);
            }

            if (!is_null($this->s__path3)) {
                unlink($this->s__path3);
            }

            $mail->limpiar_configuracion_envio_masivo();
		}
        
        // Para medir el tiempo que emplea este script
        $end = microtime(true) - $start;
        
        $hours   = (int)($end/60/60);
        $minutes = (int)($end/60)-$hours*60;
        $seconds = $end-$hours*60*60-$minutes*60;
        $seconds = number_format((float)$seconds, 2, '.', '');
        
        toba::notificacion()->info("Emails enviados correctamente: <strong>$enviados</strong>");
        toba::notificacion()->warning("Emails que no pudieron enviarse: <strong>$no_enviados</strong>");
        toba::notificacion()->info("Tiempo transcurrido para el envío de mails: <strong>$seconds segundos</strong>");
	}
    
    /**
     * Genera un token jwt con el payload pasado por parámetro.
     * 
     * * Para el login automático se espera que se envie el campo "uid"
     * * Para enlace directo a una encuesta se espera se envien los campos "habilitacion" y "formulario"
     * * Debe enviarse además un campo "exp" para poder validar el vencimiento del token
     * 
     * @return string Token JWT
     */
    function get_token($payload)
    {
        $jwt = new kolla_jwt();
        
        if (!toba::instalacion()->es_produccion()) {
            toba::logger()->debug($payload);
        }
        
        return $jwt->encode($payload);
    }
    
    function get_habilitacion()
    {
        return isset($this->s__filtro['habilitacion']) ? $this->s__filtro['habilitacion']['valor'] : null;
    }
    
    function get_formularios_habilitados()
    {
        if ($this->habilitacion_seleccionada()) {
            if (isset($this->s__filtro['formulario_habilitado'])) {
                return $this->s__filtro['formulario_habilitado']['valor'];
            } else {
                return toba::consulta_php('consultas_formularios')->get_formularios_habilitados_habilitacion($this->get_habilitacion());    
            }    
        } else {
            return array();
        }
    }

}
?>