<?php

/**
 * Este es el director de la vista (patrÿn Builder). Se encarga de recorrer la
 * estructura del formulario, y delega en otro objeto la creaciÿn concreta de la
 * vista (vista_builder).
 */
class formulario_vista
{
    protected $formulario;
    protected $url_post;
    protected $url_base_fotos ;
    protected $id_elemento_actual; //parametro global
    protected $puede_guardar = false;
    public $builder;
    protected $texto_preliminar = null;
    protected $imprimir_respuestas_completas = false;
    protected $mostrar_aviso_guardado = false;
    protected $mostrar_progreso = false;

    /**
     * El builder determina la salida de la vista.
     * @param vista_builder $builder
     */
    function __construct(vista_builder $builder)
    {
        $this->builder = $builder;
    }

    function set_url_post($url)
    {
        $this->url_post = $url;
    }

    function set_url_base_fotos($url)
    {
        $this->url_base_fotos = $url;
    }

    function set_puede_guardar($puede)
    {
        $this->puede_guardar = $puede;
    }

    function set_formulario(formulario $form)
    {
        $this->formulario = $form;
    }

    function set_texto_preliminar($html)
    {
        $this->texto_preliminar = $html;
    }
    
    function set_imprimir_respuestas_completas($imprimir_respuestas_completas)
    {
        $this->imprimir_respuestas_completas = $imprimir_respuestas_completas;
    }
        
    function set_mostrar_aviso_guardado($mostrar_aviso_guardado)
    {
        $this->mostrar_aviso_guardado = $mostrar_aviso_guardado;
    }

    function set_mostrar_progreso($boolean)
    {
        $this->mostrar_progreso = $boolean;
    }

    function generar_interface()
    {
        $datos_form = $this->formulario->get_datos();
        $this->builder->crear_encabezado_formulario($datos_form[0]['formulario'], $this->texto_preliminar, $this->url_post, $this->puede_guardar);
        
        if ($this->mostrar_aviso_guardado) {
            $this->builder->mostrar_aviso_guardado(); 
        }
        
        $this->generar_encuestas();
        
        if ($this->mostrar_progreso) {
            $this->builder->crear_barra_progreso();
        }
        
        $this->builder->crear_cierre_formulario($datos_form[0]['formulario']);
    }

    protected function mostrar_mensajes()
    {
        $msg = $this->formulario->get_mensajes();

        if ($msg == null) {
            return;
        }

        foreach ($msg as $mg) //para los errores de cada fila
            $this->builder->crear_mensaje ($mg);
    }

    protected function generar_encuestas()
    {
        foreach($this->formulario->get_datos() as $encuesta) :
            $elemento_desc = isset($encuesta['elemento']['elemento_descripcion']) ? $encuesta['elemento']['elemento_descripcion'] : null;
            $elemento_img = isset($encuesta['elemento']['elemento_img']) ? $encuesta['elemento']['elemento_img'] : null;
            
            if ($elemento_img != null && $this->url_base_fotos) {
                $elemento_img = $this->url_base_fotos . $elemento_img;
            }
            
            $this->id_elemento_actual = $encuesta['elemento']['elemento'];

            $this->builder->crear_encabezado_encuesta(
                $encuesta['encuesta']['encuesta'],
                $encuesta['encuesta']['nombre'],
                $encuesta['bloques'],
                $encuesta['encuesta']['texto_preliminar'],
                $encuesta['dependencias']
            );

            $this->builder->crear_elemento($elemento_desc, $elemento_img);

            $this->generar_bloques($encuesta['bloques']);

            $this->builder->crear_cierre_encuesta();
        endforeach;
    }

    protected function generar_bloques($bloques)
    {
        foreach ($bloques as $bloque) {
            $id_bloque = 'b'. $this->id_elemento_actual. '_'. $bloque['bloque'];
            $this->builder->crear_encabezado_bloque($id_bloque, $bloque['nombre']);
            $this->generar_preguntas($bloque['preguntas']);
            $this->builder->crear_cierre_bloque();
        }
    }

    /**
     * Encargado de generar el html de las preguntas
     */
    protected function generar_preguntas($preguntas)
    {
        foreach ($preguntas as $pregunta) :
            if ($pregunta['dependiente_cuadro'] == 'S') {
                continue;
            }
            
            $id_html_label = formulario::get_id_label_componente($this->id_elemento_actual, $pregunta);
            
            if (repositorio_etiquetas::instance()->es_etiqueta($pregunta['componente'])) {
                repositorio_etiquetas::instance()->crear_salida($this->builder, $pregunta['componente'], $id_html_label, $pregunta['pregunta_nombre']);
                continue;
            }
            
            $error_msg = isset($pregunta['error']) ? $pregunta['error'] : '';
            
            if ($pregunta['componente'] == 'label') {
                $this->builder->crear_componente_label($id_html_label, $pregunta['pregunta_nombre']);
            } else {
                $id_html_componente = formulario::get_id_componente($this->id_elemento_actual, $pregunta);

                // Metadatos extra para html y javascript
                $pregunta['id_html_label'] = $id_html_label;
                $pregunta['id_html_componente'] = $id_html_componente;
                $pregunta['hay_error'] = isset($pregunta['error']);
                
                // Si es de tipo cuadro entonces se debe buscar las respuestas y enviarlas también
                if (in_array($pregunta['componente'], ['cuadro_simple', 'cuadro_multiple'])) {
                    $pregunta['respuestas_cuadro'] = $this->get_respuestas_cuadro($pregunta, $preguntas);
                } else {
                    $pregunta['respuestas_cuadro'] = [];
                }

                $this->builder->crear_encabezado_pregunta($pregunta);
                $this->generar_respuesta($pregunta);
                $this->builder->crear_error_label($error_msg);
                $this->builder->crear_cierre_pregunta($pregunta['expandir_ayuda'], $pregunta['ayuda']);
            }
        endforeach;
    }
    
    function get_respuestas_cuadro($pregunta, $preguntas_encuesta)
    {
        // Obtengo las preguntas fila que forman parte del cuadro y seteo lo que será el puntero actual del array
        $preguntas_fila = toba::consulta_php('co_preguntas')->get_preguntas_fila_cuadro($pregunta['pregunta']);
        $cant_preguntas_fila = count($preguntas_fila);
        $clave_actual = $pregunta['encuesta_definicion'];

        // Reindexo según el orden y obtengo la posición a partir de las claves originales
        $vals = array_values($preguntas_encuesta);
        $keys = array_keys($preguntas_encuesta);
        $pos  = array_search($clave_actual, $keys, true);

        // Tomo los 'cant_preguntas_fila' siguientes valores (sin importar claves)
        $respuestas_cuadro = $pos === false ? [] : array_slice($vals, $pos + 1, $cant_preguntas_fila);

        // Retorno las respuestas del cuadro
        return $respuestas_cuadro;
    }

    protected function generar_respuesta($pregunta)
    {
        $componente = repositorio_componentes::get_componente($pregunta['componente']);
        
        if (!isset($componente)) {
            return ;
        }
        
        $this->builder->crear_respuesta($componente, $pregunta, $this->imprimir_respuestas_completas);
    }

}
