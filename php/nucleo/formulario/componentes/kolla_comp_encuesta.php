<?php

abstract class kolla_comp_encuesta
{
	public $validador;
	public $atributos;
	public $clases;
    public $valor_diferido = null;
	protected $metadatos; // Metadatos de la pregunta

	function __construct($validador, $atributos, $clases)
	{
		$this->validador = $validador;
		$this->atributos = $atributos;
		$this->clases = $clases;
	}
	
	abstract function get_html(array $metadatos);
	
	function validar_respuesta($respuesta, $es_obligatorio)
	{
		return true;
	}

	protected function es_obligatoria()
	{
		return $this->metadatos['obligatoria'] == 'S';
	}

	protected function get_pregunta_nombre()
	{
		$nombre = $this->metadatos['pregunta_nombre'];

		$nombre .= $this->es_obligatoria() ? ' <b class="text-danger">*</b>' : '';

		if (!$this->metadatos['expandir_ayuda'] && isset($this->metadatos['ayuda']) && trim($this->metadatos['ayuda']) != '') {
			$html_ayuda = "<i class='bi bi-info-circle-fill text-secondary text-opacity-50' data-bs-toggle='tooltip' data-bs-placement='top' data-bs-title='{$this->metadatos['ayuda']}'> </i> ";

            $nombre = $html_ayuda . $nombre;
		}

		return $nombre;
	}

	/**
	 * Genera parte del html con las clases y atributos, mas la validacion
	 * @param boolean $obligatorio
	 * @return string
	 */
	protected function get_atributos()
	{
		$clases = isset($this->validador) ? $this->validador->get_clase_js_validacion() : [];
		$clases = array_merge($clases, $this->clases);

		$atributos_val = ($this->validador != null) ? ' '.$this->validador->get_atributos_js_validacion() : '';
		$clase_input =$this->get_class_css();

		$html= "class=' $clase_input ".implode(' ', $clases)."'";

		foreach($this->atributos as $atributo => $val) :
			if (!empty($val)) {
				$html.= " $atributo=$val";
			} else {
				$html.= " $atributo";
			}
		endforeach;
		
		$html.= $atributos_val;
		$html.= $this->es_obligatoria() ? ' required' : '';
        
		return $html;
	}
	
	/**
	 * Permite ir agregando atributos class dinamicamente
	 * @param string $new_class
	 */
	public function agregar_clase($new_class)
	{
	    $this->clases[] = $new_class;
	}
	
	public function borrar_clase($class)
	{
	    $this->clases = array_diff($this->clases, [$class]);
	}

	private function get_class_css()
    {
		if (!$this instanceof kolla_cp_radio && !$this instanceof kolla_cp_list) {
			return 'form-control';
		} else {
			return '';
		}
	}

	public function get_pre_pdf($completar_impreso = true)
	{
        if (isset($this->valor_diferido)) {
            return '<td height="26" style="border-top: 1px solid #EEEEEE; border-bottom: 1px solid #EEEEEE; border-right: 1px solid #EEEEEE; border-left: 1px solid #EEEEEE;" width="100%">';
        } else {
            return '<td style="border-top: 1px solid #EEEEEE; border-bottom: 1px solid #EEEEEE; border-right: 1px solid #EEEEEE; border-left: 1px solid #EEEEEE;" width="100%">';
        }
	}
	
	public function get_post_pdf()
	{
		return '</td>';
	}
	
	function get_pdf($respuestas, $imprimir_respuestas_completas = false, $respuestas_diferidas = null, $completar_impreso = true, $componenteid = null, $respuestas_cuadro = [])
	{
        $texto = isset($respuestas_diferidas) ? '('.$respuestas_diferidas.') ' : '';
		$texto .= isset($respuestas[0]['respuesta_valor']) ? $respuestas[0]['respuesta_valor'] : '';
                
		return $this->get_pre_pdf($completar_impreso).$texto.$this->get_post_pdf();
	}
    
    public function set_valor_diferido($valor_diferido)
    {
        $this->valor_diferido = $valor_diferido;
    }

	/**
	 * Devuelve la imagen en base64, opcionalmente con el tag html
	 * @todo por ahora solo para gifs
	 */
	function get_imagen_base64($imagen, $html=false)
	{
		$path = toba::instancia()->get_path_proyecto('kolla')."/www/img/$imagen";

		if (!file_exists($path)) {
			toba::logger()->error("La imagen '$imagen' no existe en el directorio www/img");
			return null;
		}

        $base64 = base64_encode(file_get_contents($path));

		if ($html) {
			return '<img src="data:image/gif;base64,' . $base64 . '" height="11">';
		} else {
			return $base64;
		}        
	}
	
}