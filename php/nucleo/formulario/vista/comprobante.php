<?php

class comprobante
{
    protected $respondido_formulario;
    protected $formulario_habilitado;
    protected $titulo_formulario;
    protected $fecha;
    protected $hashing;
    protected $codigo_recuperacion;
    protected $url_post;
    protected $habilitacion;
    protected $tipo_usuario;
    protected $usuario;
    protected $plantilla_css;
    protected $modo_debug = false;
    protected $mensaje;
    protected $es_envio_correcto;
    protected $mostrar_solo_mensaje = false;
    
    /**
     * @var comprobante_config
     */
    protected $comprobante_config;
    
    const TIPO_ACCION_ENVIAR = 1;
    const TIPO_ACCION_IMPRIMIR = 2;
    
    /**
     * @param integer $respondido_formulario Identificador del recurso respondido_formulario
     * @param integer $comprobante Identificador del recurso comprobante
     * @param date $fecha Fecha y hora de respuesta
     * @param string $url URL para el post que permite realizar acciones de descarga y envío de mails
     * @param integer $form_hab Identificador del recurso formulario_habilitado
     */
    public function __construct($respondido_formulario, $comprobante=null, $titulo_encuesta, $fecha, $url_post, $formulario_habilitado=null)
    {
        $this->respondido_formulario = $respondido_formulario;
        $this->titulo_formulario = $titulo_encuesta;
        $this->fecha = $fecha;
        $this->url_post = $url_post;
        $this->formulario_habilitado = $formulario_habilitado;
        
        if (isset($comprobante)) {
            $datos = dao_encuestas::get_comprobante($comprobante);
                        
            $this->comprobante_config = new comprobante_config($datos);
        } else {
            $this->comprobante_config = new comprobante_config();
        }
        
        if (!is_null($formulario_habilitado)) {
            $form = catalogo::consultar('consultas_formularios', 'get_formulario_habilitado', [$formulario_habilitado]);
            $hab = toba::consulta_php('consultas_habilitaciones')->get_datos_habilitacion($form['habilitacion']);
            
            if (!empty($hab)) {
                $this->habilitacion = current($hab);
            }
        }
    }
    
    function get_url()
    {
        if ($this->tipo_usuario == 'interno') {
            $this->url_post = toba::vinculador()->get_url();
        }
        
        return $this->url_post;
    }
    
    function get_codigo_recuperacion()
    {
        return $this->codigo_recuperacion;
    }
    
    function get_hashing()
    {
        return $this->hashing;
    }
    
    function set_modo_debug()
    {
        $this->modo_debug = true;
    }
    
    /**
     * Indica si se mostrará un mensaje genérico en lugar de los datos del comprobante
     *
     * Mantiene compatibilidad con el parámetro descarga_pdf que envía Guaraní en el caso de
     * relevamiento de becas. Si es N, se asumía que era relevamiento para becas.
     * Este parámetro sólo puede setearse por api desde sistemas externos.
     *
     * @param boolean $mostrar
     */
    function set_mostrar_solo_mensaje($mostrar)
    {
        $this->mostrar_solo_mensaje = $mostrar;
    }
    
    function mostrar_solo_mensaje()
    {
        return $this->mostrar_solo_mensaje;
    }
    
    function es_habilitacion_anonima()
    {
        return $this->habilitacion['anonima'] == 'S';
    }
    
    /**
     * Guarda ó levanta de sesión si los valores son nulos.
     * Esto es para que el hash y código duren algunos requests.
     * Esto es porque si son anónimas, no se pueden regenerar (y no se podría por ej mostrarlos y luego imprimirlos porque son 2 requests)
     *
     * @param string $codigo
     * @param string $hashing
     */
    public function set_datos_recuperacion($codigo, $hashing)
    {
        $clave_codigo = "{$this->usuario}_{$this->respondido_formulario}_codigo";
        $clave_hash = "{$this->usuario}_{$this->respondido_formulario}_hash";
        
        if ($codigo != null) {
            $_SESSION[$clave_codigo] = $codigo;
            $this->codigo_recuperacion = $codigo;
        } else {
            $this->codigo_recuperacion = isset($_SESSION[$clave_codigo]) ? $_SESSION[$clave_codigo] : null;
        }
        
        if ($hashing != null) {
            $_SESSION[$clave_hash] = $hashing;
            $this->hashing = $hashing;
        } else {
            $this->hashing = isset($_SESSION[$clave_hash]) ? $_SESSION[$clave_hash] : null;
        }
        
        if ($this->hashing == null) {
            $this->hashing  = '- El código verificador ya fue generado -';
        }
    }
    
    public function set_plantilla_css($archivo)
    {
        $this->plantilla_css = $archivo;
    }
    
    public function set_modo_interno($usuario)
    {
        $this->tipo_usuario = 'interno';
        $this->usuario = $usuario;
    }
    
    public function set_modo_interno_guest()
    {
        $this->tipo_usuario = 'guest';
    }
    
    public function set_modo_externo($usuario)
    {
        $this->tipo_usuario = 'externo';
        $this->usuario = $usuario;
    }
    
    public function set_path($path)
    {
        $this->path = $path;
    }
    
    public function generar_interface()
    {
        // Guardar y/o terminar si es necesario.
        if (isset($_POST['comprobante_imprimir'])) {
            $this->accion_imprimir();
        } else if (isset($_POST['comprobante_enviar']) ) {
            $this->accion_enviar();
        } else if (isset($_POST['respuestas_imprimir']) ) {
            $this->accion_imprimir_respuestas();
        } else {
            $this->accion_mostrar_ticket(); //default
        }
    }
    
    private function accion_enviar()
    {
        $this->accion(self::TIPO_ACCION_ENVIAR);
    }
    
    private function accion_imprimir()
    {
        $this->accion(self::TIPO_ACCION_IMPRIMIR);
    }
    
    private function accion_imprimir_respuestas()
    {
        $builder = new builder_pdf();
        $builder->set_completar_impreso(false);
        $config  = new formulario_controlador_config($this->formulario_habilitado, $this->respondido_formulario);
        $formulario_controlador = new formulario_controlador();
        
        toba::memoria()->set_dato_operacion('usuario_encuestado', $this->usuario);
        
        $config->set_vista_builder($builder);
        
        $formulario_controlador->set_configuracion($config);
        $formulario_controlador->procesar_request();
    }
    
    private function set_notificacion($mensaje, $es_envio_correcto)
    {
        $this->mensaje = $mensaje;
        $this->es_envio_correcto = $es_envio_correcto;
    }
    
    private function accion_mostrar_ticket()
    {
        if (in_array($this->tipo_usuario, ['externo', 'interno', 'guest'])) {
            $this->generar_ticket();
        } else {
            throw new ErrorException("El tipo de comprobante '{$this->tipo_usuario}' no existe");
        }
    }
    
    private function accion($tipo_accion)
    {
        $pdf = $this->get_pdf();
        
        // Creación html comprobante
        $datos = catalogo::consultar('consultas_usuarios', 'get_encuestado_por_usuario', [$this->usuario]);
        
        $html = $this->get_html_comprobante($datos);
        
        // Escribo el html en el pdf
        $pdf->writeHTML($html, true, false, true, false, 'C');
        
        if (ob_get_contents()) {
            ob_end_clean();
        }
        
        // Dependiendo del tipo de accion a realizar lo descarga o lo envia por mail
        if ($tipo_accion == self::TIPO_ACCION_IMPRIMIR) {
            // Envía al browser y fuerza la descarga del archivo
            $pdf->Output('Comprobante '.$this->titulo_formulario.'.pdf', 'D');
        } elseif ($tipo_accion == self::TIPO_ACCION_ENVIAR) {
            // Guardo el archivo en una carpeta temporal
            $path_comprobante = toba::proyecto()->get_path_temp().'/'.uniqid('comprobante_');
            
            $pdf->Output($path_comprobante, 'F');
            
            // Datos para el mail
            $direccion = $datos['email'];
            $asunto = 'Comprobante de encuesta respondida';
            $cuerpo = 'Este es un mail enviado desde el módulo de gestión de encuestas SIU-Kolla. En un archivo adjunto se encuentra el comprobante de encuesta respondida.';
            
            //Creo el mail y agrego adjunto
            $mail = new toba_mail($direccion, $asunto, $cuerpo);
            $mail->agregar_adjunto('Comprobante', $path_comprobante, 'base64', 'pdf');
            
            /**
             * @todo Esto debería estar modularizado
             */
            if (isset($this->formulario_habilitado) && !$this->es_habilitacion_anonima()) {
                $path_encuesta = toba::proyecto()->get_path_temp().'/'.uniqid('encuesta_');
                
                $builder = new builder_pdf();
                $builder->set_es_adjunto(true);
                $builder->set_path($path_encuesta);
                $builder->set_completar_impreso(false);
                $config  = new formulario_controlador_config($this->formulario_habilitado, $this->respondido_formulario);
                
                $formulario_controlador = new formulario_controlador();
                
                $config->set_vista_builder($builder);
                $formulario_controlador->set_configuracion($config);
                $formulario_controlador->procesar_request();
                
                $mail->agregar_adjunto('Encuesta', $path_encuesta, 'base64', 'pdf');
            }
            
            try {
                $mail->enviar();
                $this->set_notificacion('El mail se envió correctamente.', true);
            } catch (toba_error $e)  {
                $this->set_notificacion('El mail no se pudo enviar. Si el error persiste contáctese con el administrador.', false);
            }
            
            unlink($path_comprobante);
            
            if (isset($path_encuesta)) {
                unlink($path_encuesta);
            }
            
            $this->accion_mostrar_ticket();
        }
    }
    
    public function set_notificacion_mail_gestor($mensaje, $es_envio_correcto)
    {
        $this->set_notificacion($mensaje, $es_envio_correcto);
    }
    
    private function existe_codigo_recuperacion()
    {
        return isset($this->habilitacion) && $this->habilitacion['generar_cod_recuperacion'] == 'S' && isset($this->codigo_recuperacion);
    }
    
    private function get_titulo_formulario()
    {
        if ($this->modo_debug) {
            return 'Título de la encuesta';
        } else {
            return $this->titulo_formulario;
        }
    }
    
    private function get_titulo()
    {
        return $this->comprobante_config->get_titulo();
    }
    
    private function get_mensaje()
    {
        return $this->comprobante_config->get_mensaje();
    }
    
    /**
     * Devuelve el path relativo de la imagen del logo. Falso en caso contrario.
     *
     * @return boolean
     */
    private function get_logo()
    {
        $imagen = $this->comprobante_config->get_url_imagen();
        
        if (!isset($imagen)) {
            return false;
        }
        
        return $imagen['url'];
    }
    
    private function get_encuestado()
    {
        if ($this->modo_debug) {
            return [
                'apellidos' => 'Doe',
                'nombres' => 'John',
                'tipo_doc' => 'Documento Nacional de Identidad',
                'documento_numero' => '11222333'
            ];
        } else {
            return catalogo::consultar('consultas_usuarios', 'get_encuestado_por_usuario', [$this->usuario]);
        }
    }
    
    private function get_fecha()
    {
        $formato = new toba_formateo('html');
        
        if ($this->modo_debug) {
            $fecha = date('d/m/Y H:i');
        } else if ($this->es_habilitacion_anonima()) {
            $fecha = $formato->formato_fecha($this->fecha);
        } else {
            $fecha = $formato->formato_fecha_hora($this->fecha);
        }
        
        return $fecha;
    }
    
    private function es_usuario_externo()
    {
        return $this->tipo_usuario == 'externo';
    }
    
    //---- ticket -----------------------------------------------------------------------
    
    /**
     * Genera el html del comprobante.
     */
    private function generar_ticket()
    {
        include('nucleo/formulario/vista/header.php');
        
        if ($this->mostrar_solo_mensaje()) {
            $this->generar_layout_mensaje();
        } else {
            $this->generar_layout();
        }
        
        echo "
            <script src='encuestas/js/jquery/jquery.min.js'></script>
            <script src='encuestas/js/bootstrap.min.js'></script>";
        
        if ($this->es_usuario_externo()) {
            echo acceso_externo::obtener_script_encuesta_terminada($this->respondido_formulario);
            echo acceso_externo::obtener_script_encuesta_cargada();
        }
        
        echo "
            </body>
        </html>";
    }
    
    private function generar_layout_mensaje()
    {
        echo "
            <div class='bg-light py-lg-5 py-2' style='min-height: 100vh;'>
                <div class='container'> <!-- container -->
                    <div class='row justify-content-center'> <!-- row -->
                        <div class='col-sm-10 g-0'> <!-- col -->
                            <div class='alert alert-success text-center'>
                                Tus respuestas se registraron correctamente.
                            </div>
                        </div>
                    </div>
                </div>
            </div>";
    }
    
    private function generar_layout()
    {
        $logo = $this->get_logo();
        $mensaje = $this->get_mensaje();
        
        $columnas = $this->es_usuario_externo() ? 10 : 6;
        
        echo "
            <div class='bg-light py-lg-5 py-2' style='min-height: 100vh;'>
                <div class='container'> <!-- container -->
                    <div class='row justify-content-center'> <!-- row -->
                        <div class='col-sm-$columnas g-0 shadow-sm'> <!-- col -->
                            <div class='rounded bg-white px-5 py-4'> <!-- body -->";
        
        if (!$this->es_usuario_externo()) {
            echo "              <img src='$logo' alt='Logo comprobante' class='w-25 mb-5'>";
        }
        
        if ($mensaje_envio = $this->get_mensaje_envio()) {
            $clase = $this->es_envio_correcto() ? 'alert-success' : 'alert-danger';
            $icono = $this->es_envio_correcto() ? 'bi-check-circle-fill' : 'bi-exclamation-octagon-fill';
            
            echo "
                <div class='alert $clase alert-dismissible fade show'>
                    <i class='$icono'></i>
                    $mensaje_envio
                    <button type='button' class='btn-close'data-bs-dismiss='alert'></button>
                </div>";
        }
        
        echo "
                                <h4 class='mb-5'>{$this->get_titulo()}</h4>
                                
                                <div class='mb-5'>
                                    <p class='fw-bold mb-0'>{$this->get_titulo_formulario()}</p>";
        
        $encuestado = $this->get_encuestado();
        
        if ($this->tipo_usuario == 'interno' && $encuestado) :
        echo "
                                    <p class='mb-0'>{$encuestado['apellidos']}, {$encuestado['nombres']}</p>
                                    
                                    <p class='mb-0'>{$encuestado['documento_numero']}</p>";
        endif;
        
        echo "                      <p class='mb-0'>{$this->get_fecha()}</p>";
        
        if ($this->existe_codigo_recuperacion()) :
        echo "
                                    <p class='mb-0'>Código de recuperación: {$this->get_codigo_recuperacion()}</p>
                                    
                                    <p>Código de verificación: {$this->get_hashing()}</p>
                                    
                                    <p class='mb-0 fst-italic fw-light'>Los códigos incluídos se generaron por única vez y serán requeridos si se solicita consultar las respuestas.</p>";
        endif;
        
        echo "                  </div>
        
                                <p>$mensaje</p>";
        
        if ($this->existen_botones()) :
        $this->generar_botones();
        endif;
        
        echo "
                            </div> <!-- body -->
                        </div> <!-- col -->
                    </div> <!-- row -->
                </div> <!-- container -->
            </div>";
    }
    
    private function es_envio_correcto()
    {
        return $this->es_envio_correcto;
    }
    
    private function get_mensaje_envio()
    {
        if (isset($this->mensaje)) {
            return $this->mensaje;
        } else {
            return false;
        }
    }
    
    /**
     * Existen botones para mostrar?
     */
    private function existen_botones()
    {
        if ($this->habilitacion['descarga_pdf'] == 'N') {
            return false;
        }
        
        return $this->comprobante_config->get_permite_descarga() ||
        $this->comprobante_config->get_permite_descarga_respuestas() ||
        $this->comprobante_config->get_permite_envio_email();
    }
    
    private function permite_descarga()
    {
        return $this->comprobante_config->get_permite_descarga();
    }
    
    private function permite_descarga_respuestas()
    {
        return  $this->comprobante_config->get_permite_descarga_respuestas() &&
        isset($this->formulario_habilitado) &&
        isset($this->habilitacion) &&
        $this->habilitacion['anonima'] == 'N';
    }
    
    private function permite_envio_email()
    {
        return $this->comprobante_config->get_permite_envio_email() && $this->tipo_usuario == 'interno';
    }
    
    private function generar_botones()
    {
        if (!$this->existen_botones()) {
            return ;
        }
        ?>

        <form action="<?php echo $this->get_url(); ?>" method="post" class='mt-5'>
            <?php toba_manejador_sesiones::enviar_csrf_hidden() ?>
            
            <div class="d-grid gap-2">

            <?php if ($this->permite_descarga()) : ?>
                <button class='btn btn-primary' value='comprobante_imprimir' name='comprobante_imprimir' type='submit'>Guardar comprobante</button>
            <?php endif; ?>

            <?php if ($this->permite_descarga_respuestas()) : ?>
                <button class='btn btn-primary' value='respuestas_imprimir' name='respuestas_imprimir' type='submit'>Descargar respuestas</button>
            <?php endif; ?>

            <?php if ($this->permite_envio_email()) : ?>
                <button class='btn btn-primary' value='comprobante_enviar' name='comprobante_enviar' type='submit'>Enviar por correo</button>
            <?php endif; ?>
            
            </div>
        </form>

        <?php
    }
    
    private function get_pdf()
    {
        // Creación pdf y seteos
        $format = [120, 150];
        $pdf = new TCPDF('Portrait', PDF_UNIT, $format, false, 'ISO-8859-1');
        $pdf->SetPrintHeader(false);
        $pdf->SetPrintFooter(false);
        $pdf->AddPage();
        $pdf->SetFontSize(10);
        $pdf->SetFont('helvetica');
        $pdf->SetMargins(10, 15, 10);
        $pdf->SetAutoPageBreak(true, 20);
        
        return $pdf;
    }
	
    /**
     * Genera el comprobante en el sistema de archivos
     * 
     * @param array $datos
     * @param string $fecha
     */
    public function crear_comprobante_adjunto($datos)
    {
        $pdf = $this->get_pdf();

        // Creación html comprobante
        $html = $this->get_html_comprobante($datos);
        
        // Escribo el html en el pdf y guardo la salida en un archivo
		$pdf->writeHTML($html, true, false, true, false, 'C');
        
        $pdf->Output($this->path, 'F');
    }
    
    /**
     * Devuelve el html del comprobante para utilizarlo en la salida de TCPDF
     * 
     * @param array $datos
     * @param string $fecha
     * @return string
     */
    function get_html_comprobante($datos)
    {
        $html = "
            <div style=\"text-align: left;\">";
            
        if (!$this->es_usuario_externo()) {
            
            $html .= $this->get_html_logo();
        }
		
        // HTML
        $html .= "
                <h2>{$this->get_titulo()}</h2>

                <p><strong>{$this->titulo_formulario}</strong></p><br>";
		
        if ($this->tipo_usuario == 'interno' && $datos) {
            $html .= "{$datos['apellidos']}, {$datos['nombres']}<br>{$datos['documento_numero']}<br>";
        }
        
        $html .= "{$this->get_fecha()}<br>";
		
        if ($this->existe_codigo_recuperacion()) {
            $html .= "Código de recuperación: {$this->get_codigo_recuperacion()}<br>Código de verificación: {$this->get_hashing()}";
        }
        
        $html .= "</div>";
		
        return $html;
    }
    
    function get_html_logo()
    {
        $imagen = $this->comprobante_config->get_url_imagen();
        
        $type = pathinfo($imagen['path'], PATHINFO_EXTENSION);

        $base64 = base64_encode(file_get_contents($imagen['path']));
        
        return '<img src="data:image/' . $type . ';base64,' . $base64 . '" width="80" />';
    }

}
