<?php

$acceso_externo = new acceso_externo();
$acceso_externo->procesar();

class acceso_externo
{
    private static $instancia;
    public $titulo_formulario; // La configuración del controlador

    // Parámetros del hash
    private $config;
    private $habilitacion;
    private $formulario_externo;
    private $accion;
    private $codigo_recuperacion;

    // Datos a recuperar
    private $hash_recuperacion;    
    private $codigo_externo;
    private $datos_habilitacion;
    private $formulario_habilitado;
    private $formulario_respondido;

    public function __construct()
    {
        self::$instancia = $this;
    }
    
    function get_codigo_externo()
    {
        return $this->codigo_externo;
    }

    function get_habilitacion()
    {
        return $this->habilitacion;
    }

    function get_formulario()
    {
        return $this->formulario_habilitado;
    }

    function get_formulario_externo()
    {
        return $this->formulario_externo;
    }

    function get_password_sistema_externo()
    {
        return $this->datos_habilitacion['password_se'];
    }

    function get_accion()
    {
        return $this->accion;
    }

    function procesar()
    {
        try {
            kolla::logger()->debug('Comienza acceso externo');
            
            $this->procesar_parametros_memoria();
            $this->validar_y_cargar_habilitacion();
            $this->validar_acceso();
            $this->cargar_formulario_habilitado();            
            $this->validar_vigencia_y_limites();
            $this->generar_respuesta();
        } catch (Exception $e) {
            kolla::logger()->error($e->getTraceAsString());
            
            $vista = new error_vista($e->getMessage());
            $vista->generar_interface();
        }
    }

    /**
     * Genera el script js para avisar a sistemas externos que se respondió una encuesta.
     */
    public static function obtener_script_encuesta_terminada($respondido_formulario)
    {
        return self::$instancia->helper_script_encuesta_terminada($respondido_formulario);
    }

    /**
     * Genera el script js para avisar a sistemas externos la altura de la página (por si quieren ajustar)
     */
    public static function obtener_script_encuesta_cargada()
    {
        return self::$instancia->helper_script_encuesta_cargada();
    }

    private function helper_script_encuesta_terminada($respondido_formulario)
    {
        $param = url_encuestas::get_token_callback_js($this->habilitacion, $this->codigo_externo, $this->formulario_externo, $this->datos_habilitacion['password_se']);
        
        if (is_null($respondido_formulario)) { // Si por algún motivo se vuelve a ingresar y no se tiene el dato de respondido formulario (por ej en anónimas).
            $res = $this->get_respondido_encuestado();
        } else {
            $res = dao_encuestas::get_respondido_formulario($respondido_formulario);
        }
        
        $fecha_terminado = $res['respuesta_ampliada_terminada'] == 'S' ? $res['fecha_respuesta_ampliada'] : $res['fecha_terminado'];

        return "
            <script>
                window.parent.postMessage(
                    {
                        h: '$this->habilitacion',
                        t: '$param',
                        fecha_terminado: '$fecha_terminado',
                        name: 'encuesta_terminada'
                    },
                    '*'
                );
            </script>";
    }

    private function helper_script_encuesta_cargada()
    {
        return "
            <script>
                $(window).on('load', function() {
                    var height = $(document).height();
                    console.log('Encuesta cargada - Alto: ' + height);

                    window.parent.postMessage(
                        {
                            height: height,
                            name: 'encuesta_cargada'
                        },
                        '*'
                    );
                });
            </script>";
    }

    private function procesar_parametros_memoria()
    {
        kolla::logger()->debug('Procesar parámetros');

        // Validación de parámetros
        $this->habilitacion = kolla::memoria()->get_parametro(url_encuestas::param_habilitacion);

        if (!validador::es_valido($this->habilitacion, validador::TIPO_INT)) {
            $this->throw_error('[ERROR ACCESO] parámetro incorrecto.');
        }
    }

    private function validar_y_cargar_habilitacion()
    {
        kolla::logger()->debug('Validar y cargar formulario');

        // Validación existencia de habilitación, formulario habilitado y vigencia
        $res = catalogo::consultar('dao_encuestas', 'get_datos_habilitacion', [$this->get_habilitacion()]);

        if (!$res) {
            $this->throw_error('[ERROR ACCESO] No se encontraron encuestas habilitadas.');
        }

        if ($res['estado_sistema'] != 'A') {
            $this->throw_error('[ERROR ACCESO] El sistema no está habilitado.');
        }
        
        $this->datos_habilitacion = $res;
    }

    /**
     * Valida la exitencia de parámetros mínimos que vienen codificados en la url
     */
    private function validar_acceso()
    {
        kolla::logger()->debug('Validar acceso');

        $hash = $this->decodificar_url();
            
        // El parámetro h no coincide con el recuperado de la base
        if ($hash['habilitacion'] != $this->get_habilitacion()) {
            $this->throw_error('[ERROR ACCESO] No se pudo procesar correctamente el pedido.');
        }
        
        // Código externo es obligatorio
        if ($hash['codigo_externo'] == '') {
            $this->throw_error('[ERROR ACCESO] Faltan datos mínimos para el acceso.');
        }

        // Visualización de respuestas
        if (isset($hash['accion']) && $hash['accion'] == 'ver_respuestas') {
            $anonima = $this->datos_habilitacion['anonima'] == 'S';
            $gen_cod = $this->datos_habilitacion['generar_cod_recuperacion'] == 'S';

            // Sólo se pueden ver las respuestas si se cuenta con el código de recuperación
            if ($anonima && $gen_cod && (empty($hash['codigo_recuperacion']) || empty($hash['hash_validacion']))) {
                $this->throw_error('[ERROR ACCESO] Código o hash de recuperación incorrectos');
            } elseif ($anonima && !$gen_cod) {
                $this->throw_error('[ERROR ACCESO] No se puede visualizar una encuesta anónima que no genera código de recuperación.');
            }
        }

        $this->codigo_externo = $hash['codigo_externo'];
        $this->formulario_externo = $hash['formulario'];
        $this->accion = $hash['accion'];
        $this->codigo_recuperacion = $hash['codigo_recuperacion'];
        $this->hash_recuperacion = $hash['hash_validacion'];

        kolla::logger()->debug('URL decodificada');
    }

    private function validar_vigencia_y_limites()
    {
        kolla::logger()->debug('Validar vigencia y límites');

        // Si no visualizo respuestas entonces continúo con los controles
        if ($this->get_accion() != 'ver_respuestas') {
            // Valido si está vigente en la fecha original o si tiene prorroga verificar que no se haya pasado
            $fecha_desde = $this->datos_habilitacion['fecha_desde'];
            
            // Si tiene prorroga entonces cambio la fecha sino mantengo la original.
            $fecha_hasta = isset($this->formulario_respondido['prorroga_hasta'])? $this->formulario_respondido['prorroga_hasta'] : $this->datos_habilitacion['fecha_hasta'];
            
            $hoy = date('Y-m-d');

            if ($fecha_desde > $hoy || $fecha_hasta < $hoy) {
                $this->throw_error('[ERROR] El formulario no se encuentra vigente.');
            }
            
            // Determino si ya se completo el cupo de respuestas para la habilitación
            if (toba::consulta_php('consultas_habilitaciones')->alcanzo_limites($this->get_habilitacion())) {
                $this->throw_error('Se ha alcanzado la cantidad máxima de respuestas permitidas para este formulario, no es posible registrar otra respuesta.');
            }
        } else { 
            // Verificar el hash de recuperación en caso de anónima
            $this->verificar_hash_anonima();
        }
    }
    
    private function verificar_hash_anonima()
    {
        if ($this->es_habilitacion_anonima()) {
            $formulario = $this->formulario_respondido;
            $hashing = null;

            if (!empty($formulario) && $formulario['formulario_habilitado'] != $this->formulario_habilitado)  {
                // Chequear que los datos de validación correspondan a la habilitación y form indicados
                $this->throw_error('[ERROR ACCESO] No es posible validar los datos informados.');
            } elseif (!empty($formulario)) {
                // Obtener el hashing del form respondido que corresponde al código de recuperación
                $hashing = anonimato_utils::get_hash_x_identificador_formulario($formulario['respondido_formulario']);
            }
            
            // Validar que se corresponda el hash informado con el que se calcula para las respuestas
            if (is_null($hashing) || ($this->hash_recuperacion != $hashing)) {
                $this->throw_error('[ERROR] La validación del código de recuperación no fue exitosa.');
            }
        }
    }
    
    private function es_habilitacion_anonima()
    {
        return $this->datos_habilitacion['anonima'] == 'S';
    }

    private function throw_error($mensaje)
    {
        toba::notificacion()->agregar($mensaje, 'info');
        
        throw new toba_error_validacion($mensaje);
    }

    private function decodificar_url()
    {
        $token = kolla::memoria()->get_parametro(url_encuestas::param_token);
        
        return url_encuestas::decodificar_token_seguridad($token, $this->get_password_sistema_externo());
    }

    private function cargar_formulario_habilitado()
    {
        kolla::logger()->debug('Cargar formularios');

        $es_legacy = $this->es_habilitacion_legacy();
        
        if ($es_legacy) {
            $metodo = 'get_formulario_habilitado_legacy';
        } else {
            $metodo = 'get_formulario_habilitado';
        }
        
        $res = dao_encuestas::$metodo($this->get_habilitacion(), $this->get_formulario_externo());
        
        if (!$res) {
            $this->throw_error('[ERROR ACCESO] La encuesta no existe.');
        }
        
        $this->formulario_habilitado = $res['formulario_habilitado'];
        $this->titulo_formulario = $res['nombre'];

        // Recupero la respuesta (si la hubiera) de sge_respondido_formulario
        $this->formulario_respondido = $this->get_respondido_encuestado();
    }
	
    private function es_habilitacion_legacy() 
    {
        $habilitacion = quote($this->get_habilitacion());

        $sql = "
            SELECT
                habilitacion
            FROM
                sge_habilitacion AS sh
            WHERE
                EXISTS (SELECT
                            formulario_habilitado
                        FROM
                            sge_formulario_habilitado sfh
                        WHERE
                                sfh.habilitacion = $habilitacion
                            AND sfh.formulario_habilitado_externo IS NULL)";

        $res = kolla_db::consultar_fila($sql);

        return $res !== false; // Si hay resultado es habilitacion legacy
    }

    private function generar_respuesta()
    {
        // Para anónimas se recupera el respondido_formulario con el código de recuperación
        $this->crear_configuracion_formulario();
        
        if ($this->accion != 'ver_respuestas' && $this->ya_termino()) {
            $comprobante = $this->crear_comprobante($this->config->get_respondido_formulario(), $this->titulo_formulario, $this->formulario_respondido['fecha'], $this->config->get_encuestado());
            
            if ($this->config->get_generar_codigo_recuperacion()) {
                $comprobante->set_datos_recuperacion($this->get_random_guardado(), null);
            }
            
            $comprobante->generar_interface();
            
            return;
        }

        kolla::logger()->debug('Control de respuesta repetida completado.');
        
        $vista = new builder_externos();
        $this->config->set_vista_builder($vista);
        $controlador = new formulario_controlador();
        $controlador->set_configuracion($this->config);

        if ($controlador->procesar_request()) {
            // El controlador sabe cuál es el id de respondido formulario
            $resp_encuestado = $this->get_respondido_encuestado();
            
            // Lo guardo para recuperarlo cuando se solicite el comprobante.
            $_SESSION[$this->get_clave_session()] = $controlador->get_configuracion()->get_respondido_formulario();
            
            $comprobante = $this->crear_comprobante($controlador->get_configuracion()->get_respondido_formulario(), $this->titulo_formulario, $resp_encuestado['fecha'], $controlador->get_configuracion()->get_encuestado());

            if ($this->config->get_generar_codigo_recuperacion()) {
                $comprobante->set_datos_recuperacion($controlador->get_random_guardado(), $controlador->get_hash());
            }

            $comprobante->generar_interface();
        }
    }

    /**
     * Si la encuesta es anónima recupera el dato de sge_respondido_formulario.
     * La validación del código de recuperación la hice al inicio del request.
     */
    private function get_respondido_encuestado()
    {
        if ($this->datos_habilitacion['anonima'] == 'S' &&
            $this->datos_habilitacion['generar_cod_recuperacion'] == 'S' &&
            $this->accion == 'ver_respuestas' ) {
            $codigo_recuperacion = toba::db()->quote($this->codigo_recuperacion);

            $sql = "
                SELECT
                    'anonimo' AS respondido_encuestado,
                    respondido_formulario,
                    formulario_habilitado,
                    terminado,
                    NULL AS ignorado,
                    NULL AS fecha,
                    NULL AS fecha_terminado,
                    prorroga_hasta,
                    respuesta_ampliada_terminada,
                    fecha_respuesta_ampliada
                FROM
                    sge_respondido_formulario
                WHERE
                    codigo_recuperacion = $codigo_recuperacion";
        } else {
            $sistema = quote($this->datos_habilitacion['sistema']);
            $cod_ext = quote($this->codigo_externo);
            $form_habilitado = quote($this->formulario_habilitado);

            $sql = "
                SELECT
                    respondido_encuestado,
                    sre.respondido_formulario,
                    srf.formulario_habilitado,
                    sre.terminado,
                    ignorado,
                    sre.fecha,
                    sre.fecha::date AS fecha_terminado,
                    srf.prorroga_hasta,
                    srf.respuesta_ampliada_terminada,
                    srf.fecha_respuesta_ampliada
                FROM
                    sge_respondido_encuestado AS sre
                    LEFT OUTER JOIN sge_respondido_formulario AS srf ON sre.respondido_formulario = srf.respondido_formulario
                WHERE
                        sistema = $sistema
                    AND codigo_externo = $cod_ext
                    AND sre.formulario_habilitado = $form_habilitado";
        }
        
        $res = kolla_db::consultar_fila($sql);
        
        // En caso de anónimas, recupero el código de session si existe
        if ($res && is_null($res['respondido_formulario']) && isset($_SESSION[$this->get_clave_session()])) {
     		$res['respondido_formulario'] = $_SESSION[$this->get_clave_session()];
     	}
        
        return $res;
    }
    
    private function get_clave_session()
    {
        return "{$this->codigo_externo}_{$this->formulario_habilitado}_rf";
    }

    private function crear_configuracion_formulario()
    {
        $respondido_formulario = !$this->formulario_respondido ? null : $this->formulario_respondido['respondido_formulario'];

        $config = new formulario_controlador_config($this->get_formulario(), $respondido_formulario);
        $config->set_datos_habilitacion($this->datos_habilitacion);
        
        if ($this->accion != 'ver_respuestas') {
            // Está configurado el protocolo?
            $protocolo = toba_parametros::get_redefinicion_parametro('kolla', 'protocolo_url_post_form_externo', false);

            // Sino fallback según lo que diga el server
            if (!$protocolo) {
                if (strtolower(substr($_SERVER['SERVER_PROTOCOL'], 0, 5)) == 'https') {
                    $protocolo = 'https';
                } else {
                    $protocolo = 'http';
                }
            }

            $url = $protocolo.'://'.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'];
            
            $config->set_url_post($url);
        }
        
        $config->set_codigo_externo($this->get_codigo_externo());
        $config->set_editable($this->accion != 'ver_respuestas');
        
        $this->config = $config;
    }

    private function crear_comprobante($respondido_formulario, $titulo, $fecha, $usuario)
    {
        $comprobante = new comprobante($respondido_formulario, $this->datos_habilitacion['comprobante'], $titulo, $fecha, $this->config->get_url_post(), $this->formulario_habilitado);
        $comprobante->set_modo_externo($usuario);
        
        // Esto se da sólo en Guaraní, se marca con N cuando se trata de un relevamiento de becas
        $comprobante->set_mostrar_solo_mensaje($this->datos_habilitacion['descarga_pdf'] == 'N');
        
        return $comprobante;
    }

    private function get_random_guardado()
    {
        $sistema = quote($this->datos_habilitacion['sistema']);
        $cod_ext = quote($this->codigo_externo);
        $form_habilitado = quote($this->formulario_habilitado);

        $sql = "
            SELECT
                rf.codigo_recuperacion
            FROM
                sge_respondido_encuestado re
                JOIN sge_respondido_formulario rf ON re.respondido_formulario = rf.respondido_formulario
            WHERE
                    re.sistema = $sistema
                AND re.codigo_externo = $cod_ext
                AND re.formulario_habilitado = $form_habilitado";

        $res = kolla_db::consultar_fila($sql);
        
        if ($res) {
            return $res['codigo_recuperacion'];
        } else {
            return null;
        }
    }

    /**
     * Determina si ya se terminó de responder.
     * 
     * @param $re Arreglo con información del respondido_encuestado
     * @return boolean
     */
    private function ya_termino()
    {
        $re = $this->formulario_respondido;

        // Nunca respondió
        if (empty($re)) {
            return false;
        }
        
        // Si es anónima, y hay $re se asume respondida
        if ($this->datos_habilitacion['anonima'] == 'S') {
            return true;
        }
        
        if ($re['ignorado'] == 'S') {
            return true;
        }
        
        // Terminó en primera instancia y no tiene pedido de prórroga
        if ($re['terminado'] == 'S' && !isset($re['prorroga_hasta'])) {
           return true; 
        }
        
        // Si se pidió ampliar la respuesta y ya respondió
        if ($re['respuesta_ampliada_terminada'] == 'S') {
            return true;
        }
        
        return false;
    }

}
?>