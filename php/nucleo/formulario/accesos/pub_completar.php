<?php

class pub_completar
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

    function __construct()
    {
        $this->es_guest = true;
    }

    function es_anonima()
    {
        return $this->datos_habilitacion['anonima'] == 'S';
    }

    function es_publica()
    {
        return $this->datos_habilitacion['publica'] == 'S';
    }

    //-----------------------------------------------------------------------------------
    //---- Configuraciones --------------------------------------------------------------
    //-----------------------------------------------------------------------------------

    /**
     * Procesamiento del post/request
     */
    function procesar()
    {
        $this->procesar_parametros_memoria();
        $this->configurar_invitado();
        $this->validar_y_cargar_formulario_habilitado();
        $this->generar_respuesta();
    }

    /**
     * Inicializa el identificador del usuario invitado.
     */
    private function configurar_invitado()
    {
        $usuario = catalogo::consultar('consultas_usuarios', 'get_datos_usuario_privado');
        $this->usuario = $usuario['usuario'];
        $this->encuestado = catalogo::consultar('consultas_usuarios', 'get_codigo_encuestado', [$this->get_usuario()]);
    }

    /**
     * Identificador de habilitacion recuperado de request/session
     */
    private function get_habilitacion()
    {
        return $this->habilitacion;
    }

    /**
     * Identificador de formulario recuperado de request/session
     */
    private function get_formulario()
    {
        return $this->formulario_habilitado;
    }

    private function get_encuestado()
    {
        return $this->encuestado;
    }

    /**
     * Valida y carga los datos de habilitación y formulario.
     */
    private function validar_y_cargar_formulario_habilitado()
    {
        // Validación existencia de habilitación, formulario habilitado y vigencia
        $res = catalogo::consultar('consultas_habilitaciones', 'get_datos_formulario_habilitado_publico', [$this->get_habilitacion(), $this->get_formulario()]);

        if (!$res) {
            $this->throw_error('[ERROR] No es una encuesta pública habilitada.');
        }
        
        $this->datos_habilitacion = $res;
    }

    /**
     * Recupera y valida parámetros de habilitación y formulario.
     * Estos parámetros se pasan por $_GET y también se recuperan de $_SESSION.
     */
    protected function procesar_parametros_memoria()
    {
        kolla::logger()->debug('Procesar parámetros');

        // Parámetros del servicio
        $habilitacion = toba::memoria()->get_parametro('h');
        $formulario = toba::memoria()->get_parametro('f');

        if (isset($habilitacion)) { // Si existe, los guardo en memoria
            toba::memoria()->set_dato_operacion('kolla_habilitacion', $habilitacion);
        } else { // Sino intento recuperarlos de la memoria
            $habilitacion = toba::memoria()->get_dato_operacion('kolla_habilitacion');
        }

        if (isset($formulario)) {
            toba::memoria()->set_dato_operacion('kolla_formulario', $formulario);
        } else {
            $formulario = toba::memoria()->get_dato_operacion('kolla_formulario');
        }

        // Validación de parmámetros
        if (!ctype_digit((string)$habilitacion) || !ctype_digit((string)$formulario)) {
            kolla::logger()->error('Parámetros inválidos');

            toba::vinculador()->navegar_a(null, '12000094', null);
            exit;
        }

        $this->habilitacion = $habilitacion;
        $this->formulario_habilitado = $formulario;
    }

    private function throw_error($mensaje)
    {
        toba::notificacion()->agregar($mensaje, 'info');

        throw new toba_error_validacion($mensaje);
    }

    function get_usuario()
    {
        if (isset($this->usuario)) {
            return $this->usuario;
        } else {
            return toba::usuario()->get_id();
        }
    }

    private function get_clave_sesion()
    {
        return $this->get_usuario() . $this->get_formulario() . 'codigo';
    }

    /**
     * Control de límites de respuestas
     */
    function control_limites()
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

    /**
     * Genera la respuesta según post/request
     */
    private function generar_respuesta()
    {
        // Si se está buscando volver a responder se debe borrar el dato de sesión y redirigirse al inicio de la encuesta pública
        if (isset($_POST['reiniciar'])) {
            $_SESSION[$this->get_clave_sesion()] = null;

            toba::vinculador()->navegar_a(null, '40000174', [
                'h' => $this->get_habilitacion(),
                'f' => $this->get_formulario()
            ]);
        }

        $resp_encuestado = $this->get_respondido_formulario();
        
        $this->config = $this->crear_configuracion($resp_encuestado['respondido_formulario']);
        $controlador = new formulario_controlador();
        $controlador->set_configuracion($this->config);

        // Fecha y hora dependiendo de si la habilitación es anónima o no
        $fecha = $this->es_anonima() ? $resp_encuestado['fecha'] : $resp_encuestado['fecha_hora'];

        // Datos para evaluar el envío del mail, y sus adjuntos
        $datos_adjunto = [
            'fecha' => $fecha,
            'es_anonima' => $this->es_anonima(),
            'responder_por_encuestado' => false
        ];

        $controlador->set_datos_adjunto($datos_adjunto);

        // Si ya se respondió, se muestra nuevamente. El hash no se regenera y el código se obtiene si no es anónima
        if ($resp_encuestado['terminado'] == 'S') {
            $comprobante = $this->new_comprobante($resp_encuestado['respondido_formulario'], $controlador->get_titulo_formulario(), $fecha);
            $comprobante->set_datos_recuperacion(null, null);
            $comprobante->set_plantilla_css($this->config->get_plantilla_css());
            $comprobante->generar_interface();
            $this->links_cierre();

            return;
        }

        $this->control_limites();
        
        $vista = new builder_internos();
        $this->config->set_vista_builder($vista);

        // Se muestra por primera vez
        if ($controlador->procesar_request()) {
            $resp_formulario = $this->config->get_respondido_formulario();
            $_SESSION[$this->get_clave_sesion()] = $resp_formulario;

            $comprobante = $this->new_comprobante($resp_formulario, $controlador->get_titulo_formulario(), $fecha);
            $comprobante->set_datos_recuperacion($controlador->get_random_guardado(), $controlador->get_hash());
            $comprobante->set_plantilla_css($this->config->get_plantilla_css());
            $comprobante->generar_interface();

            $this->links_cierre();
            return;
        }
    }

    private function get_respondido_formulario()
    {
        $datos = [
            'respondido_formulario' => null,
            'terminado' => 'N',
            'fecha' => date('d/m/Y'),
            'fecha_hora' => date('d/m/Y H:i')
        ];

        if ($this->es_anonima()) {
            $datos['terminado'] = 'S';
        }

        $clave = $this->get_clave_sesion();

        if (isset($_SESSION[$clave]) && is_null($datos['respondido_formulario'])) {
            $datos['respondido_formulario'] = $_SESSION[$clave];
            $datos['terminado'] = 'S';
        }

        return $datos;
    }

    /**
     * @param $respondido_formulario
     * @return formulario_controlador_config
     */
    protected function crear_configuracion($respondido_formulario)
    {
        $url = toba::vinculador()->get_url();
        
        $config = new formulario_controlador_config($this->formulario_habilitado, $respondido_formulario, $this->datos_habilitacion);
        $config->set_datos_habilitacion($this->datos_habilitacion);
        $config->set_url_post($url);
        $config->set_encuestado($this->encuestado);
        $config->set_respondido_por(null);
        $config->set_editable(true);
        $config->set_guest(true);
        
        return $config;
    }

    private function new_comprobante($respondido_formulario, $titulo, $fecha)
    {
        $comprobante = new comprobante($respondido_formulario, $this->datos_habilitacion['comprobante'], $titulo, $fecha, $this->config->get_url_post(), $this->formulario_habilitado);

        $comprobante->set_modo_interno_guest();

        return $comprobante;
    }

    private function links_cierre()
    {
        $url_kolla = toba::vinculador()->get_url(null, '12000094', null);
        $url_responder = toba::vinculador()->get_url();

        echo "
            <div style='position: fixed; bottom: 0; left: 0; right: 0; background: white; border-top: 1px solid #ddd; padding: 8px 8px 8px; z-index: 1000;'>
                <div class='container'>
                    <div class='row justify-content-center'>
                        <div class='col-md-8 text-center'>
                            <form action='$url_responder' method='post'>
                                <a href='$url_kolla' class='btn btn-link btn-sm'>Ir a SIU Kolla</a>
                                <button class='btn btn-link btn-sm' value='reiniciar' name='reiniciar' type='submit'>Contestar nuevamente la encuesta</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>";
    }

}

?>