<?php

/**
 * Esta vista muestra las encuestas en base a Bootstrap.
 */

class builder_base implements vista_builder
{
    protected $enc_actual_text_p;
    protected $tabs_texto_maxlen = 30;
    protected $inicio_cadena_invisible = '[';
    protected $fin_cadena_invisible    = ']';

    // Si es paginada, se pone la encuesta y elemento en cada bloque, por eso se guarda el actual (el ultimo que se pidio)
    protected $tabs = false;
    protected $encuesta_ids = [];
    protected $bloques = [];
    protected $dependencias = [];
    protected $counter = 0;
    protected $flag_counter = 0;
    protected $enc_actual_id;
    protected $enc_actual_nombre;
    protected $elem_actual_desc;
    protected $elem_actual_img;

    protected $es_editable = true;
    protected $url_action_post; // Me lo manda el director, lo "cacheo"
    protected $puede_guardar;
    protected $puede_volver = true;
    protected $plantilla_css;
    protected $es_publica = false;

    protected $num_encuesta = 0;
    protected $preg_calculo_anios = [];
    protected $preg_calculo_cp = [];
    protected $preguntas_checks = [];
    protected $preguntas_list = [];
    protected $preguntas_radio = [];
    protected $preguntas_deslizador = [];
    protected $preguntas_con_opcion_exclusiva = [];
    protected $localidad = '';
    protected $localidad_cp = null;
    protected $ayuda_en_componente = false; // El componente ya imprimió la ayuda debajo de la pregunta
    const ENCUESTA_PREINSCRIPCION = 8;
    
    public function set_paginacion($paginar, $lista_pags)
	{
		$this->tabs = $paginar;
		$this->bloques = $lista_pags;
	}

	/**
	 * Nota-Implementación. Solo funciona para false. El true
	 * es por defecto, pero no se puede revertir un false.
	 * @param boolean $boolean
	 */
	public function set_editable($boolean)
	{
		$this->es_editable = $boolean;

		if (!$boolean) {
			repositorio_componentes::disable_all_components();
        }
	}

    public function set_plantilla_css($plantilla)
    {
        $this->plantilla_css = $plantilla;
    }

    public function set_es_publica($es_publica)
    {
        $this->es_publica = $es_publica;
    }

    public function puede_volver()
    {
        return toba::memoria()->get_celda_memoria_actual_id() == 'central';
    }

	public function crear_encabezado_formulario($nombre_form, $texto_preliminar, $url_action_post, $puede_guardar)
	{
		$this->url_action_post = $url_action_post;
		$this->puede_guardar = $puede_guardar;
		$clase = $this->tabs ? 'formulario-con-tabs' : '';

		if (!empty($texto_preliminar)) {
            echo "<div class='container-fluid $clase'>
                        <div class='row'>
							<div class='col-md-12 cuerpo-formulario'>
                                <div class ='well well-small'>$texto_preliminar</div>
                            </div>
						</div>
					</div>";
		}
        
        if ($this instanceof builder_externos) {
            $container = 'container-fluid';
        } else {
            $container = 'container mb-4';
        }

		echo "	<div class='$container $clase'>
	                <div>
				        <div class='cuerpo-formulario'>";

		if ($this->mostrar_texto($nombre_form)) {
			echo "<h1 class='formulario-titulo'>$nombre_form</h1>";
		}
		
		echo "<form id='formulario' name='formulario' method='post' class='form-horizontal' action='$url_action_post'>";

		toba_manejador_sesiones::enviar_csrf_hidden();
		
		if (!$this->tabs) {
		    echo "<div class='accordion accordion-flush' id='accordionKolla'>";
		}
	}

    public function crear_barra_progreso()
    {
        // Redefinir en las clases que sean convenientes
    }

    public function set_mostrar_header($con_header)
    {
        // Redefinir en las clases que sean convenientes
    }

    public function crear_cierre_formulario($nombre_formulario = null)
    {
        if ($this->es_editable) {
            $this->generar_formulario_botones();
        }
        
        if (!$this->tabs) {
            echo "</div>"; // Cierro .accordion
        }
        
        echo '</form>';
        echo '</div></div></div>';

        // Si no es builder_externos, genero el footer con el logo de Kolla.
        if (!($this instanceof builder_externos)) {
            $logo_src_img = toba_recurso::imagen_proyecto('logo-kolla-iso.png', false, null, null, 'SIU-Kolla');
            $version = toba::proyecto()->get_version();

            echo "
                <footer class='bg-light text-center text-muted py-2 mt-auto fixed-bottom'>
                    <div class='container'>
                        <div class='d-flex justify-content-center align-items-center'>
                        <img src='$logo_src_img' alt='SIU Kolla' width='25' height='25' class='me-2'>
                        <small>SIU Kolla · $version</small>
                        </div>
                    </div>
                </footer>";
        }

        $this->generar_html_componentes_flotantes();
        $this->html_scripts_fin_pagina();
        $this->html_scripts_preguntas_calculo_anios();
        $this->html_scripts_preguntas_localidad_y_cp();
        $this->html_scripts_preguntas_combo_autocompletado();
        $this->html_scripts_preguntas_checks_con_limites();
        $this->html_scripts_preguntas_list_con_limites();
        $this->html_scripts_preguntas_deslizador();
        $this->html_scripts_preguntas_radio();
        $this->html_scripts_preguntas_con_opcion_exclusiva();
        $this->html_scripts_encuesta_preinscripcion();
        $this->html_encuestas_predefinidas_js();
        $this->html_script_formulario_validacion();
    }

    protected function generar_formulario_botones()
    {
        if ($this->url_action_post == '') {
            return;
        }

        echo "<div class='resumen-errores alert-error-kolla col-md-12' style='text-align: center; margin-bottom: 2px; display: none;'></div>";
        
        echo "<div class='form-actions'>"; // Abro acciones

        if (!($this instanceof builder_externos) && !$this->es_publica) {
            $this->html_boton_cerrar();
        }

        if ($this->puede_guardar) {
            $this->html_boton_guardar('return guardar_encuesta()', 'guardar', 'submit', 'guardar');
        }

        echo '&nbsp;&nbsp;&nbsp;';
        $this->html_boton_terminar('return terminar_encuesta();', 'terminar', 'submit', 'terminar');
        echo '</div>'; // cierro Acciones
    }

	public function crear_encabezado_encuesta($encuesta, $nombre, $bloques, $texto_preliminar=null, $dependencias=[])
	{
		$this->encuesta_ids[$encuesta] = $encuesta;
        $this->dependencias[$encuesta] = $dependencias;

		$this->_html_encabezado_encuesta($encuesta, $nombre, $texto_preliminar);

		if ($this->tabs) { //las pongo a nivel de bloque

			$this->enc_actual_id     = $encuesta;
			$this->enc_actual_nombre = $nombre;
			$this->enc_actual_text_p = $texto_preliminar;

			echo "<div class='d-flex align-items-start'>
					<div class='nav flex-column nav-pills me-3' id='v-pills-tab' role='tablist' aria-orientation='vertical'>";

			foreach ($bloques as $key => $b) :
                if (substr($b['nombre'], 0, 1) == '[' && substr($b['nombre'], -1, 1) == ']') {
                    $etiqueta_tab = '<i class="bi bi-pencil-square"></i>';
                    $titulo       = 'Responder';
                } elseif (strlen($b['nombre']) > $this->tabs_texto_maxlen) {
					$etiqueta_tab = substr($b['nombre'], 0, $this->tabs_texto_maxlen - 3).'...';
                    $titulo       = $b['nombre'];
				} else {
					$etiqueta_tab = $b['nombre'];
                    $titulo       = $b['nombre'];
				}

				$this->counter++;

                $disabled = $this->counter <= 2 ? "" :"disabled";
                echo "<button class='nav-link' 
                              id='menu-b_{$this->counter}-tab'
                              data-bs-toggle='pill'
                              data-bs-target='#menu-b_{$this->counter}'
                              type='button'
                              role='tab'
                              aria-controls='menu-b_{$this->counter}'
                              data-bloque='b_{$b['bloque']}'
                              aria-selected='false' $disabled>$etiqueta_tab</button>";
			endforeach;

			$this->counter = $this->flag_counter;
			echo " </div>";
			echo "<div class='tab-content flex-fill' id='v-pills-tabContent'>";
		}
	}

	protected function _html_encabezado_encuesta($id, $nombre, $texto_preliminar)
	{
		if (!empty($texto_preliminar)) {
            echo '<div class="alert alert-secondary" role="alert">'.$texto_preliminar.'</div>';
		}

		if (!$this->tabs) {
		    echo "<div id='encuestak_$id' class='encuesta panel accordion-item'>"; // Encierro a la encuesta completa
		}

		echo "<h2 class='encuesta-titulo alert mb-3 accordion-header'>";
		
		$colapsar = $this->num_encuesta > 0 ? "collapsed": "";
		
		echo "  <button class='accordion-button $colapsar' type='button' data-bs-toggle='collapse' data-bs-target='#encuesta_bloques_{$this->num_encuesta}' aria-expanded='true' aria-controls='encuesta_bloques_{$this->num_encuesta}'>";
		

		if ($this->mostrar_texto($nombre)) {
			echo $nombre;
		}

		echo "  </button>";
		echo "</h2>";

		$collapse = $this->num_encuesta == 0 ? "show": "";
		
		echo "<div id='encuesta_bloques_{$this->num_encuesta}' class='accordion-collapse collapse $collapse' > ";
		echo " <div class='accordion-body'>";
        
		$this->num_encuesta++;
	}

	public function crear_elemento($elemento_desc, $elemento_img)
	{
		if (!$this->tabs) {
			$this->_crear_elemento($elemento_desc, $elemento_img);
		} else {
			$this->elem_actual_desc = $elemento_desc;
			$this->elem_actual_img = $elemento_img;
		}
	}

	/** TODO ver que hace esta funcion **/
	protected function _crear_elemento($elemento_desc, $elemento_img)
	{
		if ($this->es_texto_vacio($elemento_desc) && $elemento_img == null) {
			return;
		}

		if (!$this->mostrar_texto($elemento_desc)) {
			return;
		}

		if ($elemento_img == null) { //solo desc, ocupa todo el ancho
			echo "  <div class='encuesta-elemento well well-small'>
                        <h4>$elemento_desc</h4>
                    </div>
                    ";
		} else {
			echo "  <div class='encuesta-elemento well well-small clearfix'>
                        <img alt='' src='$elemento_img' class='elemento-foto' />
                        <h3>
                            $elemento_desc
                        </h3>
                    </div>
                    ";
		}
	}

	public function crear_encabezado_bloque($id, $nombre)
	{
		if ($this->tabs) {
			$this->counter++;

			echo "<div class='tab-pane fade' 
                        id='menu-b_{$this->counter}' 
                        role='tabpanel' 
                        aria-labelledby='menu-b_{$this->counter}-tab' 
                        tabindex='0'>";

			$this->_crear_elemento($this->elem_actual_desc, $this->elem_actual_img);

		}
        
		echo "<div id='$id' class='card panel-info mb-4'>";

		if ($this->mostrar_texto($nombre)) {
			echo "<div class='card-header text-center bloque'>$nombre</div>";
		}

		echo "<div class='card-body'>";
	}

	public function crear_cierre_encuesta()
	{
		if ($this->tabs) {
			echo "</div>"; // Cierro tab-content
			echo "</div>"; // Cierro tabbable
		} else {
		    //echo "</div>"; // Cierro el panel que encierra
        }

		echo "</div>";
		echo "</div>"; // cierro el div accordion-body
		echo "</div>";// cierro el div que encierra los bloques de un encuesta

		$this->flag_counter = $this->counter;
	}

	public function crear_cierre_bloque()
	{
        echo "</div> <!-- card-body -->"; // Cierro el body
		echo "</div> <!-- card -->"; // Cierro el panel

		if ($this->tabs) {
			echo "</div>"; // Cierro el tab-pane
		}
	}

    function get_componentes_base()
    {
        return [
            'texto_numeroentero',
            'texto_mail',
            'texto_numeroentero',
            'texto_numeroanio',
            'texto_numerodecimal',
            'texto_numerotelefono',
            'combo',
            'localidad',
            'localidad_y_cp',
            'combo_dinamico',
            'combo_autocompletado',
            'textarea',
            'texto'
        ];
    }

    /**
     * Genera el html de una pregunta
     * 
     * Recibe cómo parámetro un arreglo asociativo con las opciones de configuración para la pregunta.
     * 
     * @param array $metadatos Metadatos de la pregunta
     */
    public function crear_encabezado_pregunta($metadatos)
    {
        $mark  = $metadatos['obligatoria'] == 'S' ? '<b class="text-danger">*</b>' : '';
        $mark .= in_array($metadatos['componente'], ['cuadro_simple','cuadro_multiple']) ? '<i class="fw-light fs-6"> (debe brindar respuesta a todas las preguntas del cuadro)</i>' : '';
        
        echo "<div class='form-group mb-4 ".($metadatos['hay_error'] ? 'error' : '')."' id='item_pregunta_{$metadatos['encuesta_definicion']}'>";
        
        $identificador = explode('_', $metadatos['id_html_componente']);
        $this->ayuda_en_componente = false;
        switch ($metadatos['componente']) :
            case 'fecha_calculo_anios':
                $this->preg_calculo_anios[] = [
                    'disparadora' => $metadatos['id_html_componente'],
                    'receptora' => $identificador[0].'_pk_'.$metadatos['encuesta_definicion_receptora']
                ];
                break;
            case 'localidad_y_cp':
                $this->preg_calculo_cp[] = [
                    'disparadora' => $metadatos['id_html_componente'],
                    'receptora' => $identificador[0].'_pk_'.$metadatos['encuesta_definicion_receptora']
                ];
                break;
            case 'radio':
                $this->preguntas_radio[] = $metadatos;
                break;
            case 'check':
                $this->preguntas_checks[] = $metadatos;

                if (isset($metadatos['opcion_respuesta_exclusiva'])) {
                    $this->preguntas_con_opcion_exclusiva[] = $metadatos;
                }
                break;
            case 'list':
                $this->preguntas_list[] = $metadatos;

                if (isset($metadatos['opcion_respuesta_exclusiva'])) {
                    $this->preguntas_con_opcion_exclusiva[] = $metadatos;
                }
                break;
            case 'deslizador_discreto':
                $this->preguntas_deslizador[] = $metadatos;
                break;
            case 'cuadro_multiple':
                if (isset($metadatos['opcion_respuesta_exclusiva'])) {
                    $this->preguntas_con_opcion_exclusiva[] = $metadatos;
                }
                break;
        endswitch;

        echo "<div class='controls'>";
    }
    
    public function crear_cierre_pregunta($expandir_ayuda=false, $ayuda=null)
	{
		echo '</div>'; // class='controls'
        
		if (!$this->ayuda_en_componente) {
		    if ($expandir_ayuda && isset($ayuda)) {
		        echo "<div class='col-sm-12 help-block fst-italic fs-6 fw-light'><i class='bi bi-question-octagon'></i> $ayuda</div>";
		    }
		}
		
        echo '</div>'; // id='item_pregunta'
	}

	public function crear_error_label($str)
	{
		if (!empty($str)) {
			echo "<div class='invalid-feedback'>$str</div>";
		}
	}

	/* LEGACY */
	public function crear_componente_label($id, $texto)
	{
		echo "<h4 id='$id' class='encuesta-preg-etiq'>$texto</h4>";
	}

    public function crear_componente_subtitulo($id, $texto)
    {
        echo "<h4 id='$id' class='etiqueta-subtitulo etiqueta-subtitulo-color'>$texto</h4>";
    }

    public function crear_componente_titulo($id, $texto)
    {
        echo "<h2 id='$id' class='etiqueta-titulo etiqueta-titulo-color'>$texto</h2>";
    }

    public function crear_componente_texto_enriquecido($id, $texto)
    {
	    echo "<div id='$id' class='etiqueta-texto-enriquecido etiqueta-texto-enriquecido-color'>$texto</div>";
    }

    public function crear_respuesta(kolla_comp_encuesta $componente, $pregunta, $imprimir_respuestas_completas)
    {
        // kolla_comp_opciones::get_html imprime la ayuda debajo de la pregunta (el deslizador lo redefine y no la imprime)
        $this->ayuda_en_componente = $componente instanceof kolla_comp_opciones && !($componente instanceof kolla_cp_deslizador);

        if ($componente instanceof kolla_cp_localidad_y_cp) {
            // Seteo la localidad para usarla al momento de generar todos sus respectivos codigos postales (que será la pregunta siguiente)
            $this->localidad = $pregunta['respuestas'][0]['respuesta_valor'];
        }

        if ($componente instanceof kolla_cp_combo_dinamico) {
            /*
             * Generación de respuesta dinámica: Se envía además la localidad seteada en
             * la respuesta anterior, para obtener asi todos los CPs que le corresponden
             */
            $pregunta['localidad'] = $this->localidad;
            echo $componente->get_html($pregunta);            
        } else {
            echo $componente->get_html($pregunta);
        }
    }

	public function crear_mensaje($mensaje)
	{
		echo "<div class='encuesta-mensaje'>$mensaje</div>";
	}

	protected function html_boton_terminar($onclick, $name, $type, $value)
	{
		echo "<button id='btn-terminar' class='btn btn-primary' onclick='$onclick' value='$value' name='$name' type='$type'>Terminar</button>";
	}

    protected function html_boton_guardar($onclick, $name, $type, $value)
	{
		echo "<button class='btn btn-secondary' id='btn-guardar' onclick='$onclick' value='$value' name='$name' type='$type'>Guardar</button>";
	}

    protected function html_boton_volver($url=null, $name)
	{
        if (is_null($url)) {
            $action = "onClick='javascript:window.close();'";
        } else {
            $action = "href='$url'";
        }

        echo "<a id='btn-volver' class='btn btn-light float-start' $action name='$name'>Volver</a>";
	}

    protected function html_boton_cerrar()
    {
        echo "<button type='button'
                    id='btn-cerrar'
                    class='btn btn-light float-start'
                    onclick=\"if (confirm('Est&aacute; por salir del formulario de encuesta sin confirmar las respuestas. &iquest;Desea continuar?')) { window.close(); }\">
                    Cerrar
                </button>";
    }

	protected function html_encuestas_predefinidas_js()
	{
        $version = toba::proyecto()->get_parametro('proyecto', 'version');

        $scripts = '';

		if ($this->es_editable) {
			foreach ($this->dependencias as $encuesta => $dependencia) {
                $dependencias = new pregunta_dependencias($dependencia);
                $scripts .= $dependencias->get_dependencias_js();
                $file = toba_proyecto::get_path()."/www/encuestas/js/encuestas/$encuesta.js";

                if (file_exists($file)) {
					$scripts .= "<script src='encuestas/js/encuestas/$encuesta.js?v={$version}'></script>";
				}
			}
		}

		echo $scripts;
	}

	protected function generar_html_componentes_flotantes()
	{
		$comps = repositorio_componentes::get_active_components();

		if (isset($comps['localidad']) || isset($comps['localidad_y_cp'])) {
			$form_loc = new formulario_localidad();
			$form_loc->get_html();
			$form_loc->get_javascript();
		}
	}

	protected function mostrar_texto($texto)
	{
		$texto = trim($texto);
		$primer_caracter = substr($texto, 0, 1);
		$ultimo_caracter = substr($texto, -1);

		return !($primer_caracter == $this->inicio_cadena_invisible && $ultimo_caracter == $this->fin_cadena_invisible);
	}

	protected function es_texto_vacio($texto)
	{
		$texto = trim($texto);
		return $texto == null || $texto == $this->inicio_cadena_invisible.$this->fin_cadena_invisible;
	}

    protected function html_scripts_preguntas_combo_autocompletado()
    {
        $comps = repositorio_componentes::get_active_components();

        // <link href='encuestas/select2/css/select2.min.css' rel='stylesheet' />
        // <link href='encuestas/select2/css/select2-bootstrap-5-theme.css' rel='stylesheet' />
   
        if (isset($comps['combo_autocompletado'])) {
            echo "  
                    <script src='encuestas/select2/js/select2.min.js'></script>
                    <script src='encuestas/select2/js/i18n/es.js'></script>";

            echo "  <script>

                        function matchCustom(params, data) {

                            var valor  = data.text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toUpperCase();
                            var search = params.term.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toUpperCase();

                            if (valor.indexOf(search) > -1) {
                                return data;
                            }

                            return null;
                        }

                        $('.select_search').select2({
                            minimumInputLength: 3,
                            language: 'es',
                            placeholder: '',
                            allowClear: true,
                            selectOnClose: false,
                            matcher: matchCustom,
                            width: '100%',
                            dropdownAutoWidth: false,
                            theme: 'bootstrap-5'
                        });

                        $('.select2-container').on('focusout', function () { 
                            $(this).siblings('.select_search').valid();
                        });
                    </script>";
        }
    }

    protected function html_scripts_fin_pagina()
	{
        $version = toba::proyecto()->get_parametro('proyecto', 'version');

  	    echo "
            <script src='encuestas/js/jquery/jquery.min.js'></script>
            <script src='encuestas/js/jquery.validate.min.js?v={$version}'></script>
            <script src='encuestas/js/jquery.validate.config.js?v={$version}'></script>
            <script src='encuestas/js/MediatorDependientesBarraProgreso.js?v={$version}'></script>
            <script src='encuestas/js/helper_encuestas.js?v={$version}'></script>
            <script src='encuestas/js/DeshabilitarUnselectRadio.js?v={$version}'></script>";

		if ($this->tabs) {
			echo "
				<script>

				$(document).ready(function() {
					$('#btn-terminar').hide();
					
					$('#v-pills-tab button').click(function(event) {
                        var cant_bloques = $('button[id^=\'menu-b_\']').length;;

                        // ID del bloque actual
						var actual = $('button.active').attr('aria-controls');
						actual = actual.slice(actual.indexOf('-') + 1);
                        

						var index_tab = $(this).attr('aria-controls'); // El que clickeo
                        var candidato = parseInt(index_tab.slice(index_tab.indexOf('_') + 1)) + 1;
                        var index;
                     
                        // Busco el próximo que pueda clickear
                        for (var i = candidato; i <= cant_bloques; i++) {
                            if ($('#menu-b_'+i).data('habilitado') != 0) {
                                index = i;
                                break;
                            } else {
                                $('#menu-b_'+i).attr('disabled');
                            }
                        }

						validar_bloque(actual);

						if ($('#tab-'+(actual)+' div .has-error').length  > 0) {
							$('a[href=\"#tab-'+actual+'\"] > span').addClass('glyphicon-exclamation-sign')
						} else {
							$('a[href=\"#tab-'+actual+'\"] > span').removeClass('glyphicon-exclamation-sign')
						}

						var next = $('#menu-b_'+index+'-tab');
                        
						if ($(next).length) { //no es el ultimo
							next = $(next).closest('button');
                            next.removeAttr('disabled');
						} else {
							$('#btn-terminar').show();
						}
					});
				});
				</script>
			";
		}
	}

    protected function html_scripts_preguntas_calculo_anios()
    {
        if (!empty($this->preg_calculo_anios)) {
            echo "  <script>
                        function calcularAniosTranscurridos(fecha)
                        {
                            var array = fecha.split('-');
                            var dia   = parseInt(array[2], 10);
                            var mes   = parseInt(array[1], 10);
                            var anio  = parseInt(array[0], 10);

                            var fecha_actual = new Date();
                            var fecha_desde  = new Date(anio, mes - 1, dia);
                            var fecha_valida = fecha_desde.getFullYear() == anio && fecha_desde.getMonth() + 1 == mes && fecha_desde.getDate() == dia && fecha_desde.getFullYear() >= 1000;

                            if (!fecha_valida || fecha_desde > fecha_actual) {
                                return '';
                            }

                            var anios = fecha_actual.getFullYear() - fecha_desde.getFullYear();
                            var meses = fecha_actual.getMonth() - fecha_desde.getMonth();

                            if (meses < 0 || (meses === 0 && fecha_actual.getDate() < fecha_desde.getDate())) {
                                anios--;
                            }

                            return anios;
                        }
                ";

            foreach ($this->preg_calculo_anios as $pregunta) :

                $disparadora = $pregunta['disparadora'];
                $receptora   = $pregunta['receptora'];

                echo "  $('#$disparadora').focusout(function() {
                            var fecha = $(this).val();
                            var anios = calcularAniosTranscurridos(fecha);
                            $('#$receptora').val(anios);
                        });
                    ";
            endforeach;

            echo '</script>';
        }
    }
    protected function html_scripts_preguntas_checks_con_limites()
    {
        if (empty($this->preguntas_checks)) {
            return;
        }

        echo "<script> \n";
        echo "  $(document).ready(function() { \n";
        
        foreach ($this->preguntas_checks as $pregunta) :
            $encuesta_definicion = $pregunta['encuesta_definicion'];
            $minimo_selecciones  = $pregunta['minimo_selecciones'];
            $maximo_selecciones  = $pregunta['maximo_selecciones'];
            $mensaje_minimo_sel  = "Por favor, seleccione un mínimo de $minimo_selecciones";
            $mensaje_minimo_sel .= $minimo_selecciones == 1 ? ' opción de respuesta.' : ' opciones de respuestas.';
            $mensaje_maximo_sel  = "Por favor, seleccione un máximo de $maximo_selecciones";
            $mensaje_maximo_sel .= $maximo_selecciones == 1 ? ' opción de respuesta.' : ' opciones de respuestas.';
            $mensaje_min_max_sel = "Por favor, seleccione un mínimo de $minimo_selecciones y un máximo de $maximo_selecciones opciones de respuestas.";
            $name_input = $pregunta['id_html_componente'];
            
            if (isset($minimo_selecciones) && isset($maximo_selecciones)) {
                echo "$(\"input[name*='$name_input']\").rules('add',{rangelength: [$minimo_selecciones, $maximo_selecciones],messages: {rangelength:'$mensaje_min_max_sel'}});\n";
            } elseif (isset($minimo_selecciones)) {
                echo "$(\"input[name*='$name_input']\").rules(
                            'add', 
                            {
                                minlength: {
                                    param: $minimo_selecciones,
                                    depends: function(element) {
                                                nombre = $(element).prop('name');
                                                return $(element).prop('required') || $('[name=\"'+nombre+'\"]:checked').length > 0;
                                             }
                            },
                            messages: {
                                minlength: '$mensaje_minimo_sel'
                            },
                        }); \n";
            } elseif (isset($maximo_selecciones)) {
                echo "$(\"input[name*='$name_input']\").rules(
                            'add',
                            {
                                maxlength: {
                                    param: $maximo_selecciones,
                                    depends: function(element) {
                                                nombre = $(element).prop('name');
                                                return $(element).prop('required') || $('[name=\"'+nombre+'\"]:checked').length > 0;
                                             }
                                },
                            messages: {
                                maxlength: '$mensaje_maximo_sel'
                            }
                        }); \n";
            }
        endforeach;
        echo "  });";
        echo "</script>";
    }
    
    protected function html_scripts_preguntas_radio()
    {
        if (empty($this->preguntas_radio)) {
            return ;
        }

        echo "<script> \n";
        echo "$(document).ready(function(){ \n";
        
        foreach ($this->preguntas_radio as $pregunta) {
            if ($pregunta['obligatoria'] == 'S') {
                echo "$('input[type=\"radio\"][name=\"{$pregunta['id_html_componente']}\"]').rules('add',{required: true});";
            }
        }
        echo "})";
        echo "</script>";
    }
    
    protected function html_scripts_preguntas_con_opcion_exclusiva()
    {
        if (empty($this->preguntas_con_opcion_exclusiva)) {
            return ;
        }

        foreach ($this->preguntas_con_opcion_exclusiva as $pregunta) :
            
            echo '<script>';
            
            switch ($pregunta['componente']) :
                case 'list':
                    $this->html_scripts_preguntas_con_opcion_exclusiva_list($pregunta);
                    break;
                case 'check':
                    $this->html_scripts_preguntas_con_opcion_exclusiva_check($pregunta);
                    break;
                case 'cuadro_multiple':
                    $this->html_scripts_preguntas_con_opcion_exclusiva_cuadro_multiple($pregunta);
                    break;
            endswitch;
            
            echo '</script>';
        endforeach;
    }
    
    protected function html_scripts_preguntas_con_opcion_exclusiva_list($pregunta)
    {
        $id_opcion_list = $pregunta['id_html_componente'];
        $opcion_excluyente = $pregunta['opcion_respuesta_exclusiva'];

        echo "
            // Creación del evento change para una pregunta de tipo LIST
            $(document).ready(function() {
                $('#$id_opcion_list').change(function() {

                    var opciones_seleccionadas = $(this).find('option:selected');
                    var opcion_excluyente_seleccionada = false;

                    //Verifica si la opción excluyente está seleccionada
                    opciones_seleccionadas.each(function() {
                        if ($(this).val() === '$opcion_excluyente') {
                            opcion_excluyente_seleccionada = true;
                        }
                    });

                    if (opcion_excluyente_seleccionada) {
                        //Deseleccionar todas las opciones menos la opción excluyente
                        $('#$id_opcion_list option').prop('selected', false);
                        $('#$id_opcion_list option[value=' + '$opcion_excluyente' + ']').prop('selected', true);

                        //Deshabilitar todas las demás opciones excepto la opción excluyente
                        $('#$id_opcion_list option').prop('disabled', true);
                        $('#$id_opcion_list option[value=' + '$opcion_excluyente' + ']').prop('disabled', false);
                    } else {
                        //Si no es la opción excluyente, habilitar todas las opciones
                        $('#$id_opcion_list option').prop('disabled', false);
                    }
                });
            });
        ";
    }
    
    protected function html_scripts_preguntas_con_opcion_exclusiva_check($pregunta)
    {
        $id_opcion_check = $pregunta['id_html_componente'].'.'.$pregunta['opcion_respuesta_exclusiva'];
        $opcion_excluyente = '"'."[id$='$id_opcion_check']".'"';

        echo "
            //Creación del evento change para una pregunta de tipo CHECK
            $(document).ready(function() {
                $($opcion_excluyente).change(function() {
                    var fila = $(this).parent().parent().find('input');

                    if ($($opcion_excluyente).is(':checked')) {
                        //Si se selecciona la opción excluyente, deshabilitar el resto
                        fila.prop('checked', false).prop('disabled', true);
                        $(this).prop('checked', true).prop('disabled', false);
                    } else {
                        //Si se deselecciona la opción excluyente, habilitar el resto
                        fila.prop('disabled', false);
                    }
                });
            });
        ";
    }
    
    protected function html_scripts_preguntas_con_opcion_exclusiva_cuadro_multiple($pregunta)
    {
        $identificador = explode('_', $pregunta['id_html_componente']);
        
        foreach ($pregunta['respuestas_cuadro'] as $respuesta) {
            $encuesta_definicion = $respuesta['encuesta_definicion'];
            $id_opcion_cuadro = $identificador[0].'_pk_'.$encuesta_definicion.'.'.$pregunta['opcion_respuesta_exclusiva'];
            $id_opcion_excluyente_cuadro = '"'."[id$='$id_opcion_cuadro']".'"';

            echo "
                // Creación del evento change para una pregunta de tipo CUADRO MULTIPLE
                $(document).ready(function() {
                    $($id_opcion_excluyente_cuadro).change(function() {

                        var fila = $(this).closest('tr');

                        if ($(this).is(':checked')) {
                            // Si el checkbox excluyente está seleccionado, deshabilitar los demás checkboxes en la fila
                            fila.find('.form-check-input').prop('checked', false).prop('disabled', true);
                            $(this).prop('checked', true).prop('disabled', false);
                        } else {
                            // Si se deselecciona, habilitar nuevamente los checkboxes
                            fila.find('.form-check-input').prop('disabled', false);
                        }
                    });
                });
            ";
        }
    }
    
    protected function html_scripts_preguntas_deslizador()
    {
        if (empty($this->preguntas_deslizador)) {
            return ;
        }

        echo "<script> \n";
        echo "$(document).ready(function(){ \n";
        
        foreach ($this->preguntas_deslizador as $pregunta){
            echo "$('#{$pregunta['id_html_componente']}').parents('.deslizador').addClass('form-control');";
            echo "$('#{$pregunta['id_html_componente']}').rules('add',{ inicial_deslizador:true, digits:true ,range:[{$pregunta['minimo_selecciones']},{$pregunta['maximo_selecciones']}]});";
            if($pregunta['obligatoria'] == 'S'){
                echo "$('#{$pregunta['id_html_componente']}').rules('add',{required:true});";
            }
        }
        echo "})";
        echo "</script>";
    }
    
    protected function html_scripts_preguntas_list_con_limites()
    {
        if (empty($this->preguntas_list)) {
            return;
        }

        echo "<script> \n";
        echo "  $(document).ready(function(){ \n";

        foreach ($this->preguntas_list as $pregunta) :
            $encuesta_definicion = $pregunta['encuesta_definicion'];
            $minimo_selecciones  = $pregunta['minimo_selecciones'];
            $maximo_selecciones  = $pregunta['maximo_selecciones'];
            $mensaje_minimo_sel  = "Por favor, seleccione un mínimo de $minimo_selecciones";
            $mensaje_minimo_sel .= $minimo_selecciones == 1 ? ' opción de respuesta.' : ' opciones de respuestas.';
            $mensaje_maximo_sel  = "Por favor, seleccione un máximo de $maximo_selecciones";
            $mensaje_maximo_sel .= $maximo_selecciones == 1 ? ' opción de respuesta.' : ' opciones de respuestas.';
            $mensaje_min_max_sel = "Por favor, seleccione un mínimo de $minimo_selecciones y un máximo de $maximo_selecciones opciones de respuestas.";
            $name_input = $pregunta['id_html_componente']."[]";
            
            if (isset($minimo_selecciones) && isset($maximo_selecciones)) {
                echo "$(\"select[name*='$name_input']\").rules(
                        'add', 
                        {
                            rangelength: [$minimo_selecciones, $maximo_selecciones],
                            messages: {
                                rangelength: '$mensaje_min_max_sel'
                            }
                        });\n";
            } elseif (isset($minimo_selecciones)) {
                echo "$(\"select[name*='$name_input']\").rules(
                        'add',
                        {
                            minlength: $minimo_selecciones,
                            messages: {
                                minlength: '$mensaje_minimo_sel'
                            }
                        });\n";
            } elseif (isset($maximo_selecciones)) {
                echo "$(\"select[name*='$name_input']\").rules(
                        'add',
                        {
                            maxlength: $maximo_selecciones,
                            messages: {
                                maxlength: '$mensaje_maximo_sel'
                            }
                        });\n";
            }
        endforeach;
        
        echo "  });";
        echo "</script>";
    }

    protected function html_scripts_preguntas_localidad_y_cp()
    {
        foreach ($this->preg_calculo_cp as $pregunta) :
            $disparadora = $pregunta['disparadora'];
            $receptora   = $pregunta['receptora'];

            $url = toba::vinculador()->get_url(null, 38000170, null, ['menu' => 0, 'celda_memoria' => '0123456']);

            echo "  <script>
                        $('#$disparadora').change(function() {
                            var loc = $(this).val();

                            $.ajax({
                                url : '$url',
                                data : {localidad : loc},
                                type : 'GET',

                                success : function(response) {
                                    $('#$receptora').html(response).fadeIn();
                                },

                                error : function(xhr, status) {
                                    alert('Status Error: ' + status);
                                }
                            });
                        })
                    </script>
                ";
        endforeach;
    }

    protected function html_scripts_encuesta_preinscripcion()
    {
        if ($this->existe_encuesta_preinscripcion()) {
            $encuesta_preinscripcion = new encuesta_preinscripcion();
			$encuesta_preinscripcion->get_javascript();
        }
    }

    protected function html_script_formulario_validacion()
    {
        $version = toba::proyecto()->get_parametro('proyecto', 'version');

        echo "  
                <script src='encuestas/js/kolla.js?v={$version}'></script>
                <script src='encuestas/js/bootstrap.bundle.min.js?v={$version}'></script>
                <script src='encuestas/js/mask/jquery.inputmask.min.js?v={$version}'></script>
                <script src='encuestas/js/mask/bindings/inputmask.binding.js?v={$version}'></script>

                <script>
                    // Solo agregar el evento del tooltip si hay elementos tooltip en la página
                    document.addEventListener(\"DOMContentLoaded\", function() {
                        const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle=\"tooltip\"]');
                        if (tooltipTriggerList.length > 0) {
                            [...tooltipTriggerList].forEach(el => new bootstrap.Tooltip(el));
                        }
                    });
                </script>

                <script>
                    $(document).ready(function() {
                        $('#formulario input, #formulario select, #formulario textarea').focusout(function() {
                            $('#formulario').validate().element(this);
                        });
                    });
                </script>
            ";
    }

    protected function existe_encuesta_preinscripcion()
    {
        foreach ($this->encuesta_ids as $value) {
            if ($value == self::ENCUESTA_PREINSCRIPCION) {
                return true;
            }
        }

        return false;
    }

    public function mostrar_aviso_guardado()
    {
        echo "  <div class='alert alert-success alert-dismissible fade show text-center'>
                    <i class='bi-check-circle-fill'></i>
                    <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                    Tus respuestas se guardaron exitosamente.
                </div>
            ";
    }
}
?>