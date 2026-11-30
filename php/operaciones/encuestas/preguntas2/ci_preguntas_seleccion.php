<?php

class ci_preguntas_seleccion extends ci_navegacion_por_ug
{
    protected $s__formulario;
    protected $s__ml_preguntas;
    protected $s__ml_respuestas;
    protected $s__respuesta_tabulada;
    protected $s__es_pregunta_no_editable;
    protected $s__form_respuesta_exclusiva;
    protected $s__codigos_sel_exclusiva = [];

    const RADIO = 2;
    const CHECK = 5;
    const TEXTO_NUMERO_EDAD = 13;
    const TIPO_FECHA_CALCULO_ANIOS = 16;
    const LOCALIDAD_Y_CP = 18;
    const COMBO_DINAMICO = 19;
    const TEXTO_ENRIQUECIDO = 22;
    const CUADRO_MULTIPLE = 24;
    const CUADRO_SIMPLE = 25;
    
    //-----------------------------------------------------------------------------------
    //---- auxiliares -------------------------------------------------------------------
    //-----------------------------------------------------------------------------------
    
    function resetear()
    {
        unset($this->s__formulario);
        unset($this->s__es_pregunta_no_editable);
        unset($this->s__ml_preguntas);
        unset($this->s__ml_respuestas);
        unset($this->s__respuesta_tabulada);
        unset($this->s__form_respuesta_exclusiva);
    }
    
    function get_respuestas_para_combo($codigo=null)
    {
        return toba::consulta_php('consultas_encuestas')->get_respuestas_para_combo($codigo, $this->get_ug());
    }

    function get_respuestas_para_combo_seleccion_exclusiva($codigo=null)
    {
        if (!$this->s__codigos_sel_exclusiva) {
			return array();
		}

        $respuestas = [];
        $where = 'TRUE';
        
        if (isset($unidad_gestion)) {
            $where = 'tr.unidad_gestion = ' . kolla_db::quote($unidad_gestion);
        }
        
        foreach ($this->s__codigos_sel_exclusiva as $key => $codigo_sel) {
        
            $resp = toba::consulta_php('consultas_encuestas')->get_respuestas_para_combo_seleccion_exclusiva($codigo, $codigo_sel, $this->get_ug());
            
            if (!empty($resp)) {
                $respuestas[$key] = $resp;
            }
        }

        return $respuestas;
    }

    function ajax__setear_descripcion($codigos, toba_ajax_respuesta $respuesta)
    {
        $respuestas = [];
        $this->s__codigos_sel_exclusiva = $codigos;

        if (empty($codigos)) {
            $respuesta->set($respuestas);
            return;
        }

        foreach ($codigos as $key => $codigo) {
            
            $codigo_descr = toba::consulta_php('consultas_encuestas')->get_respuestas_codigo($codigo, $this->get_ug());
            $respuestas[$codigo] = $codigo_descr;
        }
		
		$respuesta->set($respuestas);
    }
    
    function get_listado()
    {
        $this->set_ug();
        $filtro = $this->get_filtro('p')." AND p.oculta = 'N'";
        return toba::consulta_php('consultas_encuestas')->get_preguntas($filtro);
    }
    
    function get_etiquetas_cuadro()
    {
        return array('preguntas');
    }
    
    function es_pregunta_no_editable()
    {
        return $this->s__es_pregunta_no_editable;
    }
	
    //------------------------------------------------------------------------------------
    //---- Pantalla seleccion ------------------------------------------------------------
    //------------------------------------------------------------------------------------
    
    function conf__seleccion(toba_ei_pantalla $pantalla)
    {
        $this->dep('filtro')->columna('nombre')->set_condicion_fija('contiene', true);
    }
    
    //------------------------------------------------------------------------------------
    //---- Pantalla edicion --------------------------------------------------------------
    //------------------------------------------------------------------------------------
    
    function conf__edicion(toba_ei_pantalla $pantalla)
    {
        if ($this->pregunta()->esta_cargada()) {
            $datos = $this->get_pregunta();
            
            if (toba::consulta_php('co_preguntas')->es_pregunta_receptora_cascada($datos['pregunta']) || toba::consulta_php('consultas_encuestas')->esta_en_uso_en_encuesta($datos['pregunta'])) {
                $pantalla->eliminar_evento('eliminar');
            }
            
            $this->s__es_pregunta_no_editable = toba::consulta_php('consultas_encuestas')->es_pregunta_no_editable($datos['pregunta']);
            
            if ($this->es_pregunta_no_editable()) {
                $pantalla->eliminar_dep('form_respuesta');
            }
        } else {
            $pantalla->eliminar_evento('eliminar');
            $this->s__es_pregunta_no_editable = false;
        }
    }
    
    //-----------------------------------------------------------------------------------
    //---- formulario -------------------------------------------------------------------
    //-----------------------------------------------------------------------------------

    function conf__form_pregunta(toba_ei_formulario $form)
    {
        if (isset($this->s__formulario)) {
            $form->set_datos($this->s__formulario);
            unset($this->s__formulario);
        } elseif ($this->pregunta()->esta_cargada()) {
            $datos = $this->get_pregunta();
            
            if ($datos['componente_numero'] == self::TIPO_FECHA_CALCULO_ANIOS) {
                $datos_pregunta_dep   = $this->get_pregunta_cascada();
                $pregunta_dependiente = toba::consulta_php('co_preguntas')->get_pregunta($datos_pregunta_dep['pregunta_receptora']);
                $datos['pregunta_calculo_anios'] = $pregunta_dependiente['nombre'];
            }

            if ($datos['componente_numero'] == self::TEXTO_ENRIQUECIDO) {
                $datos['texto_enriquecido'] = $datos['nombre'];
            }
            
            if ($this->pregunta_respuesta_exclusiva()->esta_cargada() && $datos['utiliza_datos_tabla'] == 'S') {
                $respuesta_exclusiva = $this->get_pregunta_respuesta_exclusiva();
                $datos['respuesta'] = $respuesta_exclusiva['respuesta'];
            }
            
            $form->set_datos($datos);

            // Determinar si es una pregunta que no se puede modificar
            if ($this->es_pregunta_no_editable()) {
                $form->set_modo_descripcion(false);
                $form->set_descripcion('Esta pregunta no se puede editar. Solo se podrá cambiar el texto de la descripción resumida que es de uso interno.', 'warning');
                
                if ($this->pantalla()->existe_evento('eliminar')) {
                    $this->pantalla()->evento('eliminar')->anular();
                }
                    
                $form->set_solo_lectura();
                $form->ef('descripcion_resumida')->set_solo_lectura(false);
            }
        } else {
            $form->set_datos(array('unidad_gestion' => $this->s__ug));
        }
    }

    function evt__form_pregunta__modificacion($datos)
    {
        $this->validar_datos($datos);
        
        // Contemplo que en caso de que se este modificando un texto enriquecido tengo que pasarle los datos como si fuese el componente pregunta (nombre)
        if ($datos['componente_numero'] == self::TEXTO_ENRIQUECIDO) {
            $datos['nombre'] = $datos['texto_enriquecido'];
        }
        
        $this->s__formulario = $datos;
        $this->set_pregunta($datos);
        
        $estilos_con_opcion_exclusiva = in_array($this->s__formulario['componente_numero'], [4, 5, 24]);
        
        if ($estilos_con_opcion_exclusiva && $this->s__formulario['utiliza_datos_tabla'] == 'S' && isset($this->s__formulario['respuesta'])) {
            $this->set_pregunta_respuesta_exclusiva(array('respuesta' => $this->s__formulario['respuesta']));
        } else {
            $this->eliminar_pregunta_respuesta_exclusiva();
        }
    }
    
    //-----------------------------------------------------------------------------------
    //---- form_respuesta ---------------------------------------------------------------
    //-----------------------------------------------------------------------------------

    function conf__form_respuesta(toba_ei_formulario $form)
    {
        $form->set_modo_descripcion(false);
        $form->set_descripcion('Las respuestas que se agreguen utilizando este formulario, quedarán registradas aún cuando decida no guardar la pregunta.');
    }

    function evt__form_respuesta__agregar($datos)
    {
        $datos['unidad_gestion'] = $this->get_ug();

        $sql = sql_array_a_insert('sge_respuesta', $datos);

        // Esto no está dentro de una transacción, siempre se guarda en el repo de respuestas
        toba::db()->ejecutar($sql);

        $secuencia = toba::db()->recuperar_secuencia('sge_respuesta_seq');

        // Toda cosa nueva que se agregue debe ser tratado como un alta en el ml

        $fila = [
            'pregunta'              => $this->pregunta()->esta_cargada() ? $this->pregunta()->get_columna('pregunta') : null,
            'respuesta'             => $secuencia,
            'apex_ei_analisis_fila' => 'A',
            'orden'                 => isset($datos['orden']) ? $datos['orden'] : 1000
        ];

        // Para que no falle porque el padre no está creado
        if (!$this->pregunta()->esta_cargada()) {
            $this->set_pregunta($this->s__formulario);
        }

        if ($this->s__formulario['componente_numero'] != self::CUADRO_SIMPLE && $this->s__formulario['componente_numero'] != self::CUADRO_MULTIPLE) {
            $this->respuestas()->procesar_filas([$fila]);
        } else {
            $this->s__respuesta_tabulada = [$fila];
        }
    }
    
    //-----------------------------------------------------------------------------------
    //---- form_respuesta_exclusiva -----------------------------------------------------
    //-----------------------------------------------------------------------------------

    function conf__form_respuesta_exclusiva(toba_ei_formulario $form)
    {
        if (isset($this->s__form_respuesta_exclusiva)) {
            $form->set_datos($this->s__form_respuesta_exclusiva);
        } else {
            $datos = $this->get_pregunta_respuesta_exclusiva();
            $form->set_datos($datos);
        }
        
        if ($this->es_pregunta_no_editable()) {
            $form->set_solo_lectura();
        }
    }
    
    function evt__form_respuesta_exclusiva__modificacion($datos)
    {
        $this->s__form_respuesta_exclusiva = $datos;

        if ($this->s__formulario['utiliza_datos_tabla'] == 'N' && isset($datos['respuesta'])) {
            $this->set_pregunta_respuesta_exclusiva($datos);
        } elseif (!isset($this->s__formulario['respuesta'])) {
            $this->eliminar_pregunta_respuesta_exclusiva();
        }
    }
    
    //-----------------------------------------------------------------------------------
    //---- ml_preguntas ----------------------------------------------------------------
    //-----------------------------------------------------------------------------------

    function conf__ml_preguntas(toba_ei_formulario_ml $form_ml)
    {
        if (isset($this->s__ml_preguntas)) {
            $form_ml->set_datos($this->s__ml_preguntas);
        } elseif ($this->pregunta()->esta_cargada()) {
            $datos = $this->get_pregunta();
            $form_ml->set_datos(toba::consulta_php('co_preguntas')->get_preguntas_fila_cuadro($datos['pregunta']));
        }
        
        if ($this->es_pregunta_no_editable()) {
            $form_ml->set_solo_lectura();
            $form_ml->desactivar_agregado_filas();
            $form_ml->desactivar_ordenamiento_filas();
        }
    }
    
    function evt__ml_preguntas__modificacion($datos)
    {
        $this->s__ml_preguntas = array();
        
        foreach ($datos as $key => $value) {
            if ($value['apex_ei_analisis_fila'] != 'B') {
                $this->s__ml_preguntas[] = $value;
            }
        }
    }

    //-----------------------------------------------------------------------------------
    //---- ml_respuestas ----------------------------------------------------------------
    //-----------------------------------------------------------------------------------

    function conf__ml_respuestas(toba_ei_formulario_ml $form_ml)
    {
        $pregunta = $this->get_pregunta();
        
        if (isset($pregunta)) {
            if ($pregunta['componente_numero'] != self::CUADRO_SIMPLE && $pregunta['componente_numero'] != self::CUADRO_MULTIPLE) {
                $form_ml->set_datos($this->get_respuestas());
            } else {
                if (isset($this->s__ml_respuestas)) {
                    $form_ml->set_datos($this->s__ml_respuestas);
                } else {
                    $preguntas = toba::consulta_php('co_preguntas')->get_preguntas_fila_cuadro($pregunta['pregunta']);
                    $form_ml->set_datos(toba::consulta_php('consultas_encuestas')->get_opciones_respuesta($preguntas[0]['pregunta_fila']));
                }
            }
        }
        
        if ($this->es_pregunta_no_editable()) {
            $form_ml->set_solo_lectura();
            $form_ml->desactivar_agregado_filas();
            $form_ml->desactivar_ordenamiento_filas();
        }
    }
    
    function evt__ml_respuestas__modificacion($datos)
    {
        if (!in_array($this->s__formulario['componente_numero'], [self::CUADRO_SIMPLE, self::CUADRO_MULTIPLE])) {
            $this->validar_baja($datos);
            $this->respuestas()->procesar_filas($datos);
            $this->validar_modificacion();
        } else {
            if ($this->s__respuesta_tabulada) {
                $respuestas = [];
                foreach ($datos as $dato) :
                    if ($dato['apex_ei_analisis_fila'] != 'B') { // No debo tener en cuenta los eliminados
                        $respuestas[] = $dato;
                    }
                endforeach;
                
                $this->s__ml_respuestas = array_merge($respuestas, $this->s__respuesta_tabulada);
                unset($this->s__respuesta_tabulada);
            } else {
                $this->s__ml_respuestas = $datos;
            }
        }
    }
    
    //-- Auxiliares

    function garantizar_consistencia_asociaciones($datos) 
    {
        $tabla = $this->get_pregunta();
        
        if (isset($tabla) && !empty($tabla)) {
            $id_pregunta = $tabla['pregunta'];
            if ($this->es_de_respuestas_asociadas($tabla) && !$this->es_de_respuestas_asociadas($datos)) {
                $sql = "DELETE FROM sge_pregunta_respuesta WHERE pregunta = $id_pregunta";
                kolla_db::ejecutar($sql);
            }
        }
    }
	
    function es_de_respuestas_asociadas($preg)
    {
        return in_array($preg['componente_numero'], [2,3,4,5,17]) && empty($preg['tabla_asociada']);
    }

    function get_campos_tabla_codigo($tabla) 
    {
        $columnas = toba::db()->get_definicion_columnas($tabla);

        //Se filtran columnas con tipos distintos de integer ya que no se permiten códigos distintos de este tipo
        foreach ($columnas as $key => $columna) {
            if ($columna['tipo_sql'] != 'integer') {
                unset($columnas[$key]);
            }
        }

        return $columnas;
    }

    function get_campos_tabla_descripcion($tabla)
    {
        return toba::db()->get_definicion_columnas($tabla);
    }
    
    function get_campos_tabla_registros($tabla, $codigo, $descripcion)
    {
        $sql = "SELECT  $tabla.$codigo      AS codigo,
                        $tabla.$descripcion AS descripcion
                FROM    $tabla";

        return kolla_db::consultar($sql);
    }

    function get_orden_tipo()
    {
        return array(
            array(
                'orden'       => 'ASC ',
                'descripcion' => 'Ascendente'
            ),
            array(
                'orden'       => 'DESC',
                'descripcion' => 'Descendente'
            )
        );
    }
    
    function insertar_pregunta_cascada($nombre, $componente_numero, $tabla_asociada = null, $tabla_asociada_codigo = null, $tabla_asociada_descripcion = null, $tabla_asociada_orden_campo = null, $tabla_asociada_orden_tipo = null)
    {
        $unidad_gestion       = $this->s__formulario['unidad_gestion'];
        $descripcion_resumida = substr(trim($nombre), 0, 30);
        $modelo_act_encuestas = kolla::abm('act_encuestas');
        $pregunta = $modelo_act_encuestas->insertar_pregunta($nombre, $componente_numero, $unidad_gestion, $descripcion_resumida, 'S', $tabla_asociada, $tabla_asociada_codigo, $tabla_asociada_descripcion, $tabla_asociada_orden_campo, $tabla_asociada_orden_tipo);
        
        //Retorna el identificador de la pregunta creada
        return $pregunta;
    }
    
    function actualizar_pregunta_cascada($pregunta, $nombre)
    {
        $modelo_act_encuestas = kolla::abm('act_encuestas');
        $modelo_act_encuestas->actualizar_pregunta($pregunta, $nombre);
    }
    
    function eliminar_pregunta_dependiente($pregunta)
    {
        $modelo_act_encuestas = kolla::abm('act_encuestas');
        $modelo_act_encuestas->eliminar_pregunta($pregunta);
    }
    
    function get_lista_tablas()
    {
        return toba::consulta_php('consultas_encuestas')->get_lista_tablas($this->s__ug);
    }
    
    /**
     * Valida datos de la pregunta
     */
    function validar_datos($datos)
    {
        //Validación de minimo y maximo
        // 1. Asignar variables si existen para limpiar el código
        $tieneMin = isset($datos['minimo_selecciones']) && $datos['minimo_selecciones'] !== '';
        $tieneMax = isset($datos['maximo_selecciones']) && $datos['maximo_selecciones'] !== '';
        
        $min = $tieneMin ? (int)$datos['minimo_selecciones'] : null;
        $max = $tieneMax ? (int)$datos['maximo_selecciones'] : null;
        
        // Validación 1: Si existe máximo, no puede ser 0
        if ($tieneMax && $max <= 0) {
            throw new toba_error('La cantidad máxima de opciones a seleccionar debe ser mayor a cero.');
        }
        
        // Validación 2: El mínimo no puede ser negativo
        if ($tieneMin && $min < 0) {
            throw new toba_error('La cantidad mínima de opciones no puede ser un valor negativo.');
        }
        
        // Validación 3: Si ambos existen, el máximo no puede ser menor que el mínimo
        if ($tieneMin && $tieneMax) {
            if ($max < $min) {
                throw new toba_error('La cantidad mínima debe ser menor o igual a la cantidad máxima de opciones a seleccionar.');
            }
        }
        
        if (isset($datos['tabla_asociada'])) {
            if (!isset($datos['tabla_asociada_codigo'])) {
                throw new toba_error('El campo Código es obligatorio.');
            }

            if (!isset($datos['tabla_asociada_descripcion'])) {
                throw new toba_error('El campo Descripción es obligatorio.');
            }
            
            $cant_registros = toba::consulta_php('consultas_encuestas')->get_cantidad_registros_tabla_asociada($datos['tabla_asociada']);
            
            $advertencia_maximo = isset($datos['maximo_selecciones'])  && $datos['maximo_selecciones'] > $cant_registros ? true : false;
            $advertencia_minimo = isset($datos['minimo_selecciones'])  && $datos['minimo_selecciones'] > $cant_registros ? true : false;
            
            if (!($advertencia_minimo || $advertencia_maximo)) {
                return;
            }
            
            $notificacion = 'Tenga en cuenta que ';
            
            if ($advertencia_maximo && $advertencia_minimo) {
                $notificacion .= 'las <b>Cantidades mínima y máxima de opciones a seleccionar</b> son mayores a la cantidad de registros de la <b>Tabla asociada</b> elegida para la pregunta.';
            } elseif ($advertencia_maximo) {
                $notificacion .= 'la <b>Cantidad máxima de opciones a seleccionar</b> es mayor a la cantidad de registros de la <b>Tabla asociada</b> elegida para la pregunta. Considere modificar uno de los dos valores debido a posibles errores que pueden surgir al momento de contestar la encuesta.';
            } else {
                $notificacion .= 'la <b>Cantidad mínima de opciones a seleccionar</b> es mayor a la cantidad de registros de la <b>Tabla asociada</b> elegida para la pregunta. Considere modificar uno de los dos valores debido a posibles errores que pueden surgir al momento de contestar la encuesta.';
            }
            
            toba::notificacion()->agregar($notificacion, 'warning');
        }
    }
    
    /**
     * Valida datos que se hayan modificado (procesar_filas)
     */
    function validar_modificacion()
    {
        if ($this->pregunta()->get_columna('pregunta') == null) { // Si se trata de una pregunta nueva, no tengo que validar preguntas dependientes
            return;
        }
        
        $detalle = $this->respuestas()->get_filas();
        
        foreach ($detalle as $cursor => $d) {

            if (!$this->respuestas()->existe_fila($cursor)) {
                continue; //Se trata de una fila nueva, por lo que no es necesario validarla
            }
            
            $cambios = $this->respuestas()->get_cambios_fila($cursor);
            
            if (!empty($cambios) && isset($cambios['respuesta'])) { // Solo se analiza los cambios en la respuesta
                $pregunta = $this->pregunta()->get_columna('pregunta');
                if (kolla::co('co_preguntas_dependientes')->existe_valor_dependiente($pregunta, $cambios['respuesta']['anterior'])) {
                    throw new toba_error('La respuesta que quiere eliminar se está utilizando en una pregunta dependiente.');
                }
            }
        }
    }
    
    /**
     * Valida datos que se hayan eliminado (apex_ei_analisis_fila)
     */
    function validar_baja($detalle)
    {
        foreach ($detalle as $cursor => $r) :
            if ($r['apex_ei_analisis_fila'] == 'B') {
                $this->respuestas()->set_cursor($cursor);
                $respuesta = $this->respuestas()->get();
                $this->respuestas()->resetear_cursor();
                
                $pregunta = $this->pregunta()->get_columna('pregunta');
                
                if (kolla::co('co_preguntas_dependientes')->existe_valor_dependiente($pregunta, $respuesta['respuesta'])) {
                    throw new toba_error('La respuesta que quiere eliminar se está utilizando en una pregunta dependiente.');
                }
            }
        endforeach;
    }
    
    //-----------------------------------------------------------------------------------
    //---- Datos Tabla ------------------------------------------------------------------
    //-----------------------------------------------------------------------------------
    
    /**
     * @return toba_datos_relacion
     */
    function rel()
    {
        return $this->dep('datos');
    }
    
    /**
     * @return toba_datos_tabla
     */
    function pregunta()
    {
        return $this->rel()->tabla('pregunta');
    }
    
    /**
     * @return toba_datos_tabla
     */
    function pregunta_cascada()
    {
        return $this->rel()->tabla('pregunta_cascada');
    }
    
    /**
     * @return toba_datos_tabla
     */
    function respuestas()
    {
        return $this->rel()->tabla('pregunta_respuestas');
    }
    
    /**
     * @return toba_datos_tabla
     */
    function pregunta_respuesta_exclusiva()
    {
        return $this->rel()->tabla('pregunta_respuesta_exclusiva');
    }
    
    function get_pregunta()
    {
        return $this->rel()->tabla('pregunta')->get();
    }
    
    function get_pregunta_cascada()
    {
        return $this->rel()->tabla('pregunta_cascada')->get();
    }
    
    function get_pregunta_respuesta_exclusiva()
    {
        return $this->rel()->tabla('pregunta_respuesta_exclusiva')->get();
    }
    
    function get_respuestas()
    {
        return $this->rel()->tabla('pregunta_respuestas')->get_filas();
    }
    
    function set_pregunta($datos)
    {
        $this->pregunta()->set($datos);
    }
    
    function set_pregunta_cascada($datos)
    {
        $this->pregunta_cascada()->set($datos);
    }
    
    function set_pregunta_respuesta_exclusiva($datos)
    {
        $this->pregunta_respuesta_exclusiva()->set($datos);
    }
    
    function eliminar_pregunta_cascada()
    {
        $this->pregunta_cascada()->eliminar_todo();
    }

    function eliminar_pregunta_respuesta_exclusiva()
    {
        $this->pregunta_respuesta_exclusiva()->eliminar_todo();
    }
    
    //-----------------------------------------------------------------------------------
    //---- Eventos ----------------------------------------------------------------------
    //-----------------------------------------------------------------------------------
    
    function evt__guardar() 
    {
        $datos = $this->s__formulario;
        
        if ($datos['utiliza_datos_tabla'] == 'N') {
            
            if ($datos['componente_numero'] != self::CUADRO_SIMPLE && $datos['componente_numero'] != self::CUADRO_MULTIPLE) {
                $datos_respuestas=  $this->respuestas()->get_cantidad_filas();
            } else {
                $datos_respuestas = $this->s__ml_respuestas;
            }
            
            if (!$datos_respuestas) {
                toba::notificacion()->error('Debe agregar al menos una respuesta.');
                return;
            }
            
            if (isset($this->s__form_respuesta_exclusiva['respuesta'])) {
                
                //Si esta seteada la respuesta exclusiva entonces realizo el chequeo
                $this->validar_datos_respuesta_exclusiva();
            }
        }

        try {
            $this->rel()->persistidor()->desactivar_transaccion();
            
            toba::db()->abrir_transaccion();
            
            if ($this->pregunta()->esta_cargada()) {
                // Chequear si el cambio deja respuestas desvinculadas para eliminar las asociaciones
                $this->garantizar_consistencia_asociaciones($datos);
            }
            
            $datos_pregunta_dep = $this->get_pregunta_cascada();

            if ($datos['componente_numero'] == self::TIPO_FECHA_CALCULO_ANIOS) {

                if (isset($datos_pregunta_dep)) {
                    //Actualiza nombre de la pregunta dependiente
                    $this->actualizar_pregunta_cascada($datos_pregunta_dep['pregunta_receptora'], $datos['pregunta_calculo_anios']);
                } else {
                    //Se crea la pregunta dependiente y se las relaciona
                    $pregunta_dependiente = $this->insertar_pregunta_cascada($datos['pregunta_calculo_anios'], self::TEXTO_NUMERO_EDAD);
                    $pregunta_cascada = array('pregunta_receptora' => $pregunta_dependiente);
                    $this->set_pregunta_cascada($pregunta_cascada);
                }

            } elseif ($datos['componente_numero'] == self::LOCALIDAD_Y_CP) {
                if (!isset($datos_pregunta_dep)) {
                    //Se crea la pregunta dependiente y se las relaciona
                    $tabla_asociada             = 'mug_cod_postales';
                    $tabla_asociada_codigo      = 'id';
                    $tabla_asociada_descripcion	= 'codigo_postal';
                    $tabla_asociada_orden_campo	= 'codigo';
                    $tabla_asociada_orden_tipo  = 'ASC';
                    $pregunta_dependiente = $this->insertar_pregunta_cascada('Código Postal', self::COMBO_DINAMICO, $tabla_asociada, $tabla_asociada_codigo, $tabla_asociada_descripcion, $tabla_asociada_orden_campo, $tabla_asociada_orden_tipo);
                    $pregunta_cascada = array('pregunta_receptora' => $pregunta_dependiente);
                    $this->set_pregunta_cascada($pregunta_cascada);
                }
            } else {
                // Se elimina la dependencia y la pregunta dependiente
                if (isset($datos_pregunta_dep)) {
                    $this->eliminar_pregunta_cascada();
                    $this->eliminar_pregunta_dependiente($datos_pregunta_dep['pregunta_receptora']);
                }
            }

            $this->rel()->sincronizar();
            
            if (($datos['componente_numero'] == self::CUADRO_SIMPLE || $datos['componente_numero'] == self::CUADRO_MULTIPLE) && !$this->es_pregunta_no_editable()) {
                
                if ($this->s__formulario['utiliza_datos_tabla'] == 'S') {
                    $tabla_asociada             = $this->s__formulario['tabla_asociada'];
                    $tabla_asociada_codigo      = $this->s__formulario['tabla_asociada_codigo'];
                    $tabla_asociada_descripcion = $this->s__formulario['tabla_asociada_descripcion'];
                    $tabla_asociada_orden_campo = $this->s__formulario['tabla_asociada_orden_campo'];
                    $tabla_asociada_orden_tipo  = $this->s__formulario['tabla_asociada_orden_tipo'];
                }

                $componente           = $this->s__formulario['componente_numero'] == self::CUADRO_SIMPLE ? self::RADIO : self::CHECK;
                $unidad_gestion       = $this->s__formulario['unidad_gestion'];
                $modelo_act_encuestas = kolla::abm('act_encuestas');
                $seq_pregunta_enc     = $this->pregunta()->get_columna('pregunta');
                
                if (!$seq_pregunta_enc) {
                    $seq_pregunta_enc = toba::consulta_php('co_preguntas')->get_secuencia_preguntas();
                }
                
                //Retraso el chequeo de constraints
                toba::db()->retrasar_constraints(true);
                
                $encuestas = toba::consulta_php('consultas_encuestas')->get_encuestas_con_pregunta($seq_pregunta_enc);
                
                //Elimino el esquema completo de la pregunta, incluyendo la definición de la encuesta
                toba::consulta_php('consultas_encuestas')->blanquear_datos_pregunta($seq_pregunta_enc, $encuestas);
                
                //Se insertan todas las preguntas - filas
                foreach ($this->s__ml_preguntas as $pregunta) {
                    
                    $descripcion_resumida = substr(trim($pregunta['nombre']), 0, 30);
                    
                    if ($this->s__formulario['utiliza_datos_tabla'] == 'S') {
                        $seq_preg = $modelo_act_encuestas->insertar_pregunta($pregunta['nombre'], $componente, $unidad_gestion, $descripcion_resumida, 'N', $tabla_asociada, $tabla_asociada_codigo, $tabla_asociada_descripcion, $tabla_asociada_orden_campo, $tabla_asociada_orden_tipo, 'S');
                    } else {
                        $seq_preg = $modelo_act_encuestas->insertar_pregunta($pregunta['nombre'], $componente, $unidad_gestion, $descripcion_resumida, 'N', null, null, null, null, null, 'S');

                        //Se insertan todas las asociaciones entre la pregunta y las respuestas
                        foreach ($this->s__ml_respuestas as $respuesta) {
                            
                            if ($respuesta['apex_ei_analisis_fila'] == 'B') {
                                continue;
                            }
                    
                            $modelo_act_encuestas->insertar_pregunta_respuesta($respuesta['respuesta'], $seq_preg, $respuesta['orden']);
                        }
                    }

                    //Se inserta la asociación entre la pregunta principal y la pregunta - fila
                    $modelo_act_encuestas->insertar_pregunta_cuadro($seq_pregunta_enc, $seq_preg);
                }
                
                //Se actualiza la definicion de todas las encuestas que contienen a la pregunta
                foreach ($encuestas as $encuesta) {
                    $this->actualizar_encuesta_pregunta($encuesta['encuesta'], $seq_pregunta_enc);
                }
                
                //Activo el chequeo de constraints
                toba::db()->retrasar_constraints(false);
            }
            
            toba::db()->cerrar_transaccion();
            toba::notificacion()->agregar($this->get_mensaje('guardar_ok'), 'info');
            $this->resetear();
            $this->cancelar();
        } catch(toba_error $e) {
            toba::db()->abortar_transaccion();
            toba::logger()->error($e->getMessage());
            toba::notificacion()->agregar('Ocurrió un error al dar de alta la pregunta.');
        }

        $this->dep('cuadro')->set_pagina_actual($this->dep('cuadro')->get_cantidad_paginas());
    }
    
    function validar_datos_respuesta_exclusiva()
    {
        $this->validar_opcion_incluida();
        $this->validar_minimo_selecciones();
    }
    
    function validar_opcion_incluida()
    {
        $existe = false;
        
        if (in_array($this->s__formulario['componente_numero'], [4, 5])) {
            $respuestas = $this->respuestas()->get_filas();
        } elseif ($this->s__formulario['componente_numero'] == 24) {
            $respuestas = $this->s__ml_respuestas;
        } else {
            return;
        }
        
        foreach ($respuestas as $resp) {
            if ($resp['respuesta'] == $this->s__form_respuesta_exclusiva['respuesta']) {
                $existe = true;
                break;
            }
        }
        
        if (!$existe) {
            throw new toba_error('La opción de selección exclusiva debe encontrarse entre las incluidas en el listado de respuestas asociadas.');
        }
    }
    
    function validar_minimo_selecciones()
    {
        if (isset($this->s__formulario['minimo_selecciones']) && ($this->s__formulario['minimo_selecciones'] > 1)) {
            throw new toba_error('La cantidad mínima de opciones a seleccionar contradice tener una opción exclusiva.');
        }
    }
    
    /*
     * Actualiza la encuesta con los nuevos valores de la pregunta, es decir las nuevas preguntas fila
     */
    function actualizar_encuesta_pregunta($encuesta, $seq_pregunta_enc)
    {
        $bloques = toba::consulta_php('consultas_encuestas')->get_bloques_encuesta_con_pregunta($encuesta, $seq_pregunta_enc);
        $modelo_act_encuestas = kolla::abm('act_encuestas');
        
        foreach ($bloques as $bloque) {
            
            $preguntas = toba::consulta_php('consultas_encuestas')->get_preguntas_bloque($bloque['bloque'], $encuesta);
            $orden = 0;
            
            foreach ($preguntas as $pregunta) {
                
                $orden++;
                $modelo_act_encuestas->actualizar_orden_encuesta_definicion($pregunta['encuesta_definicion'], $orden);
                
                if ($pregunta['pregunta'] == $seq_pregunta_enc) {
                    
                    foreach (toba::consulta_php('consultas_encuestas')->get_preguntas_fila($pregunta['pregunta']) as $pregunta_fila) {
                        
                        $orden++;
                        $modelo_act_encuestas->insertar_encuesta_definicion($encuesta, $bloque['bloque'], $pregunta_fila['pregunta_fila'], $orden, kolla_db::quote($pregunta['obligatoria']));
                    }
                }
            }
        }
    }
    
    function evt__eliminar()
    {
        try {
            toba::db()->abrir_transaccion();

            $this->rel()->persistidor()->desactivar_transaccion();

            $datos = $this->get_pregunta();

            if ($datos['componente_numero'] == self::TIPO_FECHA_CALCULO_ANIOS || $datos['componente_numero'] == self::LOCALIDAD_Y_CP) {
                $datos_pregunta_dep = $this->get_pregunta_cascada();
                $this->rel()->eliminar_todo();

                //Se elimina la pregunta dependiente para que no quede huerfana
                $this->eliminar_pregunta_dependiente($datos_pregunta_dep['pregunta_receptora']);
            } elseif ($datos['componente_numero'] == self::CUADRO_SIMPLE || $datos['componente_numero'] == self::CUADRO_MULTIPLE) {
                
                toba::consulta_php('consultas_encuestas')->blanquear_datos_pregunta($datos['pregunta']);
                $this->rel()->eliminar_todo();
            } else {
                $this->rel()->eliminar_todo();
            }
            
            toba::db()->cerrar_transaccion();
            
            toba::notificacion()->agregar($this->get_mensaje('eliminar_ok'), 'info');
            
            $this->cancelar();
        } catch(toba_error $e) {
            toba::db()->abortar_transaccion();
            
            $this->rel()->cargar($this->s__seleccion);
            
            throw $e;
        }
    }
    
    function evt__cancelar()
    {
        $this->resetear();
        parent::evt__cancelar();
    }
    
    //-----------------------------------------------------------------------------------
    //---- JAVASCRIPT -------------------------------------------------------------------
    //-----------------------------------------------------------------------------------

    function extender_objeto_js()
    {
        $mensaje_error_preguntas  = 'Debe agregar al menos una pregunta.';
        $mensaje_error_respuestas = 'Debe agregar al menos una respuesta.';
        $mensaje_error_preg_resp  = 'Debe agregar al menos una pregunta y una respuesta.';
        $mensaje_error_exclusiva_no_def  = 'La opción de selección exclusiva se debe encontrar entre las incluidas en el listado de respuestas asociadas.';
        
        echo "

        //---- Eventos ---------------------------------------------

        {$this->objeto_js}.evt__guardar = function()
        {
            var estilo = this.dep('form_pregunta').ef('componente_numero').get_estado();
            
            // Si es deslizador, no valido nada
            if (estilo == 23) {
                return true;
            }

            var filas_preguntas   = this.dep('ml_preguntas').get_datos();
            var no_hay_preguntas  = false;
            var no_hay_respuestas = false;
            var opcion_exclusiva_definida    = true;
            var opcion_exclusiva_incluida    = true;
            var utiliza_tabla                = this.dep('form_pregunta').ef('utiliza_datos_tabla').get_estado();
            var estilos_cuadro_preguntas     = [23,24];
            var estilos_tablas_asociadas     = [2,3,4,5,17,23,24];
            var estilos_con_opcion_exclusiva = [4,5,24];
            
            if (in_array(estilo, estilos_cuadro_preguntas)) {
                if (filas_preguntas.length == 0) {
                    no_hay_preguntas = true;
                }
            }
            
            if (in_array(estilo, estilos_tablas_asociadas) && utiliza_tabla == 'N') {
                var filas_respuestas = this.dep('ml_respuestas').get_datos();

                if (filas_respuestas.length == 0) {
                    no_hay_respuestas = true;
                }
            }
            
            if (in_array(estilo, estilos_con_opcion_exclusiva) && utiliza_tabla == 'N') {
                opcion_exclusiva_incluida = false;
                var filas_respuestas = this.dependencia('ml_respuestas').filas();
                
                if (this.dependencia('form_respuesta_exclusiva').ef('respuesta').tiene_estado()) {
                    var respuesta_exclusiva = this.dependencia('form_respuesta_exclusiva').ef('respuesta').get_estado();
                    
                    for (id_fila in filas_respuestas) {
                        var respuesta = this.dependencia('ml_respuestas').ef('respuesta').ir_a_fila(filas_respuestas[id_fila]).get_estado();
                        
                        if (respuesta_exclusiva == respuesta) {
                            opcion_exclusiva_incluida = true;
                        }
                    }
                } else {
                    opcion_exclusiva_definida = false;
                    opcion_exclusiva_incluida = true;
                }
            }
            
            if (no_hay_preguntas && no_hay_respuestas) {
                alert('$mensaje_error_preg_resp');
                return false;
            } else if (no_hay_preguntas) {
                alert('$mensaje_error_preguntas');
                return false;
            } else if (no_hay_respuestas) {
                alert('$mensaje_error_respuestas');
                return false;
            } else if (opcion_exclusiva_definida && !opcion_exclusiva_incluida) {
                alert('$mensaje_error_exclusiva_no_def');
                return false;
            }
            
            return true;
        }
        ";
    }

}
?>