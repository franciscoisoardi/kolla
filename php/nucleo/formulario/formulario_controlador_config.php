<?php

/**
 * Se separa parte de la configuracion del controlador para no llenarlo de ifs
 * y casos particulares. Si hay un nuevo acceso, se crea una nueva configuracion
 * y no hay que modificar el controlador.
 * 
 * La mayoría de las cosas "tendría" que funcionar si no se setea. En especial
 * las cosas nuevas que se agreguen.
 *
 */
class formulario_controlador_config
{
	protected $planilla; // Definicion	
	protected $respondido_formulario; // Respuestas
	protected $formulario_habilitado; // id definicion
	protected $habilitacion;
	protected $vista;
	protected $vista_builder;
    /**
     * @return formulario
     */
	protected $formulario;
	
	protected $url_post; // Si tiene url_post, entonces procesa post
	protected $url_base_fotos;
	
	protected $editable = false; // Si es editable, se pueden introducir/modificar respuestas
	
	protected $generar_codigo_recuperacion = false;
	
	protected $encuestado;
    protected $respondido_por;
    protected $sistema;
	protected $codigo_externo;
	protected $anonima;
	protected $paginada;
	protected $permite_respuesta_parcial;
    protected $estilo = null;
    protected $es_guest = false;
    protected $mostrar_progreso = false;
	protected $texto_preliminar;
	protected $imprimir_respuestas_completas;
    protected $usar_cache = true; // Salvo que se diga lo contrario, se utiliza cache si está configurada
    
    protected $guardado = false;
		
	public function __construct($formulario_habilitado, $respondido_formulario = null, $habilitacion=null)
	{
		$this->respondido_formulario = $respondido_formulario;
		$this->formulario_habilitado = $formulario_habilitado;

        if (!$habilitacion) {
            $this->habilitacion = catalogo::consultar(
                                                'consultas_habilitaciones',
                                                'get_datos_habilitacion_x_form_hab',
                                                [$formulario_habilitado],
                                                $this->get_usar_cache()
                                            );
        } else {
            $this->habilitacion = $habilitacion;
        }
		
		$this->obtener_planilla();
	}
	
	/**
	 * procesa datos del post? o solo muestra cosas
	 */
	public function procesa_post()
    {
		return isset($this->url_post) && $this->url_post != '';
	}
		
	public function get_vista() 
    {
		if ( !isset($this->vista) ) {
			$this->configurar_vista($this->vista_builder);
		}
		return $this->vista;
	}
	
	public function get_formulario()
    {
		if (!isset($this->formulario)) {
			$this->formulario = new formulario($this->planilla, $this->respondido_formulario, $this->get_usar_cache());
		}

		return $this->formulario;
	}
	
	public function get_habilitacion()
    {
	    return $this->habilitacion;
	}

	public function set_vista_builder(vista_builder $vista)
    {
		$this->vista_builder = $vista;
	}

    public function set_usar_cache(bool $usar_cache)
    {
        $this->usar_cache = $usar_cache;
    }

    public function get_usar_cache()
    {
        return $this->usar_cache;
    }
	
	public function set_datos_habilitacion($habilitacion)
    {
		$this->set_anonima($habilitacion['anonima'] == 'S');
        $this->set_estilo($habilitacion['estilo']);
        $this->set_paginada($habilitacion['paginado'] == 'S');
		$this->set_url_base_fotos($habilitacion['url_imagenes_base']);
		$this->set_generar_codigo_recuperacion($habilitacion['generar_cod_recuperacion'] == 'S');
		$this->set_imprimir_respuestas_completas($habilitacion['imprimir_respuestas_completas'] == 1);
        $this->set_mostrar_progreso($habilitacion['mostrar_progreso'] == 'S');
        $this->set_permite_respuesta_parcial($habilitacion['permite_respuesta_parcial'] == 'S');
		
        if (isset($habilitacion['encuestado'])) {
            $this->set_encuestado($habilitacion['encuestado']);
        }
        
		$this->set_sistema($habilitacion['sistema']);
		$this->texto_preliminar = $habilitacion['texto_preliminar'];
	}
	
	public function set_permite_respuesta_parcial($boolean)
    {
	    $this->permite_respuesta_parcial = $boolean;
	}
	
	public function set_editable($boolean)
    {
		$this->editable = $boolean;
	}
	
	public function set_paginada($boolean)
    {
		$this->paginada =	$boolean;
	}
    
    public function set_estilo($estilo)
    {
		$this->estilo =	$estilo;
	}
    
	public function set_anonima($boolean)
    {
		$this->anonima = $boolean;
	}

	public function set_mostrar_progreso($boolean)
    {
        $this->mostrar_progreso = $boolean;
    }
    
	public function set_sistema($int)
    {
		$this->sistema = $int;
	}
	
	public function set_url_post($url)
    {
		$this->url_post = $url;
	}
	
	public function set_url_base_fotos($url)
    {
		$this->url_base_fotos = $url;
	}
	
	public function set_encuestado($encuestado)
    {
		$this->encuestado = $encuestado;
	}
    
    public function set_respondido_por($respondido_por)
    {
		$this->respondido_por = $respondido_por;
	}
	
	public function set_codigo_externo($codigo_externo)
    {
		$this->codigo_externo = $codigo_externo;
	}
	
	public function set_generar_codigo_recuperacion($boolean)
    {
		$this->generar_codigo_recuperacion = $boolean;
	}
	
	public function set_imprimir_respuestas_completas($imprimir_respuestas_completas)
	{
		$this->imprimir_respuestas_completas = $imprimir_respuestas_completas;
	}
        
    public function set_aviso_guardado($mostrar) 
    {
        $this->guardado = $mostrar;
    }

    public function get_aviso_guardado() 
    {
        return $this->guardado;
    }
	
	public function get_imprimir_respuestas_completas()
    {
    	if (!isset($this->imprimir_respuestas_completas)) {
    		if (isset($this->formulario_habilitado)) {
	    		$this->imprimir_respuestas_completas = $this->habilitacion['imprimir_respuestas_completas'];
    		} else {
    			$this->imprimir_respuestas_completas = true;
    		}
    	}
    	
    	return $this->imprimir_respuestas_completas;
	}
	
	public function get_generar_codigo_recuperacion()
    {
		return $this->generar_codigo_recuperacion;
	}
	
	public function get_formulario_habilitado()
    {
		return $this->formulario_habilitado;
	}
	
	public function get_respondido_formulario()
    {
		return $this->respondido_formulario;
	}
    
    public function get_plantilla_css()
    {
        $estilo = catalogo::consultar(
                                'consultas_encuestas',
                                'get_estilo',
                                [$this->estilo],
                                $this->get_usar_cache()
                            );

        return $estilo['archivo'];
    }

	/**
	 * El controlador lo actualiza cuando crea un respondido_formulario nuevo.
	 */
	public function set_respondido_formulario($respondido_formulario)
    {
		$this->respondido_formulario = $respondido_formulario;
	}
	
	public function get_encuestado() 
    {
		return $this->encuestado;
	}
    
    public function get_respondido_por()
    {
        return $this->respondido_por;
    }

    public function get_sistema() 
    {
		return $this->sistema;
	}

	public function get_codigo_externo() 
    {
		return $this->codigo_externo;
	}

	public function get_anonima() 
    {
		return $this->anonima;
	}
	
	public function get_paginada() 
    {
		return $this->paginada;
	}
	
	public function get_url_post()
    {
		return $this->url_post;
	}
	
	public function set_guest($es_guest)
	{
		$this->es_guest = $es_guest;
	}
	
	public function get_puede_guardar()
    {
		return !isset($this->respondido_por) && 
		      !$this->anonima &&  // NO es anonima
		      $this->url_post && 
		      !$this->es_guest && // NO es Publica
		      $this->permite_respuesta_parcial; // Permite guardado parcial
	}

	public function get_mostrar_progreso()
    {
        return $this->mostrar_progreso;
    }

	protected function configurar_vista(vista_builder $builder)
    {
		$vista = new formulario_vista($builder);

        $builder->set_es_publica(isset($this->habilitacion['publica']) && $this->habilitacion['publica'] == 'S');
		
		$vista->set_puede_guardar($this->get_puede_guardar());
		$vista->set_texto_preliminar($this->get_texto_preliminar());

		if ( $this->url_base_fotos ) {
			$vista->set_url_base_fotos($this->url_base_fotos);
		}
		
		$builder->set_editable($this->editable);

		if (isset($this->estilo) ) {
			$builder->set_plantilla_css($this->get_plantilla_css());
		}
        
		if ( $this->paginada ) {
			$builder->set_paginacion(true, $this->get_formulario()->helper_get_lista_bloques());
		} else {
			$builder->set_paginacion(false, null);
		}
			
		if ( $this->procesa_post() ) {
			$vista->set_url_post($this->url_post);
		}

		if ( $this->mostrar_progreso) {
		    $vista->set_mostrar_progreso($this->mostrar_progreso);
        }
        
		$this->vista = $vista;
	}

	protected function obtener_planilla()
	{
		$this->planilla = catalogo::consultar(
                                        'dao_encuestas',
                                        'get_planilla_id',
                                        [$this->get_formulario_habilitado(), false],
                                        $this->get_usar_cache()
                                    );
    }
		
	protected function tiene_respuestas()
    {
		return isset($this->respondido_formulario);
	}
	
	protected function get_texto_preliminar()
    {
		return isset($this->texto_preliminar) ? $this->texto_preliminar : null;
	}
}

?>