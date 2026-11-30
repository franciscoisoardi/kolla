<?php

class builder_internos extends builder_base
{
	protected $flag_crear_barra_progreso = false;
    protected $con_header = true;

	//es igual a los externos por ahora -
	function crear_encabezado_formulario($nombre_form, $texto_preliminar=null, $url_action_post, $puede_guardar)
	{
        $title = $nombre_form; // Parámetro al header..
        $estilo = $this->plantilla_css;
        
        include ('nucleo/formulario/vista/header.php');
		
        if ($this->con_header) {
            // Datos de la institución
            $institucion = catalogo::consultar('consultas_mgi', 'get_institucion_local');
            $nombre_institucion = $institucion ? $institucion['nombre'] : 'SIU Kolla';

            // Versión del proyecto
            $version = toba::proyecto()->get_version();

            // Si existe el logo de la institución
            $logo = toba::proyecto()->get_path().'/www/img/logo_unstitucion.jpg';

            if (file_exists($logo)) {
                $logo_src_img = toba_recurso::imagen_proyecto('logo_unstitucion.jpg', false, null, null, 'SIU-Kolla');
            } else {
                $logo_src_img = toba_recurso::imagen_proyecto('logo-kolla-iso.png', false, null, null, 'SIU-Kolla');
            }

            if (toba::usuario()->get_id() != 'no_autentificado') {
                $usuario = catalogo::consultar('consultas_usuarios', 'get_encuestado_por_usuario', [toba::usuario()->get_id()]);

                $persona = texto_plano(ucwords($usuario ? $usuario['nombres'].' '.$usuario['apellidos'] : ''));

                $url = toba::vinculador()->get_url(null, '45000025'); // Logout
                $salir = "<a href='$url'>Cerrar sesión <i class='bi bi-box-arrow-right'></i></a>";
                $usuario = $persona.' ('.texto_plano(toba::usuario()->get_id()).')' . ' · '.$salir;
            } else {
                $usuario = 'no_autenticado';
            }

            $header = "
                <nav class='navbar navbar-expand-lg navbar-light bg-light sticky-top mb-3 shadow-sm'>

  			        <div class='container-fluid'>

                        <!-- Logo + nombre de institución -->
                        <a class='navbar-brand d-flex align-items-center' href='#'>
                            <img src='$logo_src_img'
                                alt='Logo'
                                width='35' height='35'
                                class='me-2'>
                            <span>$nombre_institucion</span>
                        </a>

                        <!-- Versión del sistema -->
                        <span class='navbar-text small text-muted ms-2'>
                        $version
                        </span>

                        <!-- Toggle para móviles -->
                        <button class='navbar-toggler' type='button' data-bs-toggle='collapse' data-bs-target='#navbarUser' aria-controls='navbarUser' aria-expanded='false' aria-label='Toggle navigation'>
                            <span class='navbar-toggler-icon'></span>
                        </button>

                        <!-- Info del usuario -->
                        <div class='collapse navbar-collapse justify-content-end' id='navbarUser'>
                            <ul class='navbar-nav'>
                                <li class='nav-item d-flex align-items-center'>
                                <svg xmlns='http://www.w3.org/2000/svg' width='28' height='28'
                                    fill='currentColor' class='bi bi-person-circle me-2'
                                    viewBox='0 0 16 16'>
                                    <path d='M11 6a3 3 0 1 1-6 0 3 3 0 0 1 6 0z'/>
                                    <path fill-rule='evenodd' d='M0 8a8 8 0 1 1 16 0A8 8 0 0 1 0 8zm8-7a7 7 0 0 0-5.468 11.37C3.242 
                                    11.226 4.805 10 8 10s4.757 1.225 
                                    5.468 2.37A7 7 0 0 0 8 1z'/>
                                </svg>
                                <span class='navbar-text'>
                                    $usuario
                                </span>
                                </li>
                            </ul>
                        </div>

                    </div> <!-- container-fluid -->
                </nav>";

            echo $header;
            
            // $header = "
            //     <div class='text-center cabecera sticky-sm-top text-bg-light' style='padding-top: 10px; padding-bottom: 10px; margin-bottom: 15px;'>
            //         <div class='container-fluid'>
            //             <div class='row'>
            //                 <div class='col'>
            //                     {$this->mostrar_logo()}
            //                     Versión ".toba::proyecto()->get_version()."
            //                 </div>

            //                 <div class='col'>
            //                     <svg xmlns='http://www.w3.org/2000/svg' width='35' height='35' fill='currentColor' class='bi bi-building' viewBox='0 0 16 16'>
            //                         <path fill-rule='evenodd' d='M14.763.075A.5.5 0 0 1 15 .5v15a.5.5 0 0 1-.5.5h-3a.5.5 0 0 1-.5-.5V14h-1v1.5a.5.5 0 0 1-.5.5h-9a.5.5 0 0 1-.5-.5V10a.5.5 0 0 1 .342-.474L6 7.64V4.5a.5.5 0 0 1 .276-.447l8-4a.5.5 0 0 1 .487.022zM6 8.694 1 10.36V15h5V8.694zM7 15h2v-1.5a.5.5 0 0 1 .5-.5h2a.5.5 0 0 1 .5.5V15h2V1.309l-7 3.5V15z'></path>
            //                         <path d='M2 11h1v1H2v-1zm2 0h1v1H4v-1zm-2 2h1v1H2v-1zm2 0h1v1H4v-1zm4-4h1v1H8V9zm2 0h1v1h-1V9zm-2 2h1v1H8v-1zm2 0h1v1h-1v-1zm2-2h1v1h-1V9zm0 2h1v1h-1v-1zM8 7h1v1H8V7zm2 0h1v1h-1V7zm2 0h1v1h-1V7zM8 5h1v1H8V5zm2 0h1v1h-1V5zm2 0h1v1h-1V5zm0-2h1v1h-1V3z'></path>
            //                     </svg>
            //                     <div class='header-word-wrap'>$nombre_institucion</div>";
            
            // //--- Logo institución
            // if (file_exists($logo['path'])) {
            //     $header .="<div>".toba_recurso::imagen($logo['url'], null, '34px').'</div>';
            // }
            
            // $header .= "</div>";//cierro div datos institución

            // $nombre_usuario = texto_plano(ucwords($usuario ? $usuario['nombres'].' '.$usuario['apellidos'] : ''));
            // $tipo_usuario   = texto_plano(toba::usuario()->get_id());
            
            // //--- Usuario
            
            // // Si se previsualiza desde el editor o bien la celda de memoria es popup (significa que vino desde un cuadro)
            // if (toba_editor::modo_prueba() || toba::memoria()->get_celda_memoria_actual_id() == 'popup' || toba::usuario()->get_id() == 'no_autentificado') {
            //     $salir = '';
            // } else { // De lo contrario fuerzo el logout (por ejemplo si viene desde un acceso directo a la encuesta)
            //     $url = toba::vinculador()->get_url(null, '45000025');
            //     $salir = "<a href='$url'><span class='glyphicon glyphicon-log-out'></span> Salir</a>";
            // }
            
            // $header .= "<div class='col'>
            //                 <svg xmlns='http://www.w3.org/2000/svg' width='35' height='35' fill='currentColor' class='bi bi-person-circle' viewBox='0 0 16 16'>
            //                     <path d='M11 6a3 3 0 1 1-6 0 3 3 0 0 1 6 0z'/>
            //                     <path fill-rule='evenodd' d='M0 8a8 8 0 1 1 16 0A8 8 0 0 1 0 8zm8-7a7 7 0 0 0-5.468 11.37C3.242 11.226 4.805 10 8 10s4.757 1.225 5.468 2.37A7 7 0 0 0 8 1z'/>
            //                 </svg>
            //                 <div class='header-word-wrap'> $nombre_usuario ( $tipo_usuario )</div>
            //                     $salir
            //             </div>";
            
            // $header .='</div></div></div>';//encabezado
            
            // echo $header;
        }
		
		parent::crear_encabezado_formulario($nombre_form, $texto_preliminar, $url_action_post, $puede_guardar);
	}

    /*
     * Como la barra de progreso debe estar después de los botones de guardar y terminar,
	 * levanto el flag para que se cree una vez que sea hace el cierre del formulario parcial.
	 * Es decir, entre medio del cierre de formulario de la clase "builder_base" y el que hace
	 * la clase actual (builder_internos).
     */
    public function crear_barra_progreso()
    {
        $this->flag_crear_barra_progreso = true;
    }
    
    public function set_mostrar_header($con_header)
    {
    	$this->con_header = $con_header;
    }
	
	public function crear_cierre_formulario($nombre_formulario = null)
	{
		parent::crear_cierre_formulario($nombre_formulario);

		// Creo la barra de progreso en caso de que sea necesario
		if ($this->flag_crear_barra_progreso) {
           	echo "
                <div id='contenedor-barra' class='navbar navbar-default' style='min-height: 0px; padding-top: 3px;'>
					<div id='barra-progreso' style='margin: auto; width: 200px; height: 40px;'>
					</div>
				</div>
                
                <script src='encuestas/js/progressbar.min.js'></script>
				<script src='encuestas/js/EstadoPreguntas.js'></script>
           		<script src='encuestas/js/BarraProgreso.js'></script>
           		<script src='encuestas/js/IniciadorBarraProgreso.js'></script>";
		}
        
        echo "
            </body>
        </html>";
	}
}