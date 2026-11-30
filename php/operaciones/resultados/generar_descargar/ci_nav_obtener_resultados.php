<?php

class ci_nav_obtener_resultados extends ci_navegacion_por_ug
{
    protected $s__filtro;
    protected $s__habilitaciones;
    protected $s__datos_habilitacion;
    protected $s__form_definicion;
    protected $s__llamados = 1;

    protected $s__reporte;

    function get_habilitacion()
    {
        return $this->s__datos_habilitacion['habilitacion'];
        
    }

    function get_datos_habilitacion()
    {
        return $this->s__datos_habilitacion;
    }

    function get_formularios_habilitados()
    {
        $datos = toba::consulta_php('consultas_formularios')->get_formularios_habilitados_habilitacion($this->get_habilitacion());
        
        array_unshift($datos,['formulario_habilitado'=>-1,'descripcion_completa'=>'(Todas)']);
        return $datos;
    }

    //-----------------------------------------------------------------------------------
    //---- filtro -----------------------------------------------------------------------
    //-----------------------------------------------------------------------------------

    function conf__form_filtro(toba_ei_formulario $filtro)
    {
        if (isset($this->s__filtro)) {
            $filtro->set_datos($this->s__filtro);
        }
    }

    function evt__form_filtro__filtrar($datos)
    {
        $this->s__filtro = $datos;
    }

    function evt__form_filtro__cancelar()
    {
        unset($this->s__filtro);
    }

    //-----------------------------------------------------------------------------------
    //---- listado ----------------------------------------------------------------------
    //-----------------------------------------------------------------------------------

    function get_where()
    {
        $clausulas = ['1=1'];

        if ($this->s__filtro['archivadas'] != 'T') {
            $clausulas[] = 'archivada = ' . toba::db()->quote($this->s__filtro['archivadas']);
        }

        if ($this->s__filtro['destacadas'] != 'T') {
            $clausulas[] = 'destacada = ' . toba::db()->quote($this->s__filtro['destacadas']);
        }

        $clausulas[] = 'externa = ' . toba::db()->quote($this->s__filtro['externa']);

        if (isset($this->s__filtro['fecha_desde'])) {
            $clausulas[] = 'fecha_desde >= ' . toba::db()->quote($this->s__filtro['fecha_desde']);
        }

        if (isset($this->s__filtro['fecha_hasta'])) {
            $clausulas[] = 'fecha_hasta <= ' . toba::db()->quote($this->s__filtro['fecha_hasta']);
        }

        if (isset($this->s__filtro['descripcion'])) {
            $clausulas[] = 'descripcion ILIKE ' . toba::db()->quote('%' . $this->s__filtro['descripcion'] . '%');
        }

        $clausulas[] = 'unidad_gestion = ' . toba::db()->quote($this->get_ug());

        return implode(' AND ', $clausulas);
    }

    function conf__listado(toba_ei_cuadro $cuadro)
    {
        $cuadro->set_modo_descripcion(false);
        $cuadro->set_descripcion('Se listan exclusivamente habilitaciones que tienen al menos una respuesta registrada.');

        if (isset($this->s__filtro)) {
            $this->s__habilitaciones = consultas_habilitaciones::get_resumen_estado_habilitacion($this->get_where());

            $cuadro->set_datos($this->s__habilitaciones);
        }
    }

    function evt__listado__detalle($seleccion)
    {
        $detalle = toba::consulta_php('consultas_habilitaciones')->get_habilitacion($seleccion['habilitacion']);
        $forms = toba::consulta_php('consultas_formularios')->get_formularios_habilitados_habilitacion($seleccion['habilitacion']);
        $detalle[0]['forms'] = $forms;

        $resumen = new informe_resumido();
        $tabla = $resumen->generar_resumen_completo($detalle[0]);

        toba::notificacion()->info($tabla->get_resumen());
    }

    function evt__listado__seleccion($seleccion)
    {
        // Conservar los datos de la habilitación elegida
        $key = array_search($seleccion['habilitacion'], array_column($this->s__habilitaciones, 'habilitacion'));

        unset($this->s__form_definicion);

        $this->s__datos_habilitacion = $this->s__habilitaciones[$key];

        $this->set_pantalla('definicion');
    }

    //-----------------------------------------------------------------------------------
    //---- form_definicion --------------------------------------------------------------
    //-----------------------------------------------------------------------------------

    function conf__form_definicion(toba_ei_formulario $form)
    {
        $habilitacion = $this->get_datos_habilitacion();

        $mensaje = resultados_mensajes::formatear_info_filtros($habilitacion, $this->get_filtro_config(), []);

        $form->agregar_notificacion("Los resultados a generar responden a los siguientes filtros: </br></br>" . $mensaje);

        if ($habilitacion['externa'] == 'N' && $form->existe_ef('datos_externos')) {
            $form->desactivar_efs(['datos_externos']);
        }

        if (isset($this->s__form_definicion)) {
            $form->set_datos($this->s__form_definicion);
        }
    }

    function evt__form_definicion__descargar($datos)
    {
        $this->s__form_definicion = $datos;
        $this->s__reporte = null;
    }

    function evt__form_definicion__volver()
    {
        $this->set_pantalla('seleccion');
    }

    function get_filtro_config()
    {
        $filtro = [
            'habilitacion' => $this->get_habilitacion(),
            'terminadas' => 'T',
            'codigos' => 1
        ];

        // Datos del segundo filtro
        if (isset($this->s__form_definicion)) {
            $filtro['formulario_habilitado'] = $this->s__form_definicion['formulario_habilitado'];
            $filtro['fecha_desde_respondido'] = $this->s__form_definicion['fecha_desde_respondido'] ?? null;
            $filtro['fecha_hasta_respondido'] = $this->s__form_definicion['fecha_hasta_respondido'] ?? null;
        }

        return $filtro;
    }

    function ajax__get_respuestas_recibidas($parametros, toba_ajax_respuesta $respuesta)
    {
        $respuesta->set($this->get_respuestas_recibidas_cantidad($parametros));
    }

    private function get_respuestas_recibidas_cantidad($parametros)
    {
        $h = $this->get_habilitacion();

        $formulario_habilitado = ($parametros['formulario_habilitado'] == -1)
                                    ? 'null'
                                    : $parametros['formulario_habilitado'];
        $grupo = 'null';
        $concepto = 'null';
        $elemento = 'null';
        $encuesta = 'null';
        $pregunta = 'null';
        $enc_def = 'null';
        $rta_codigo = 'null';

        $terminadas = toba::db()->quote('T'); // Estado de avance

        if (isset($parametros['fecha_desde_respondido'])) {
            $fecha = $parametros['fecha_desde_respondido'];

            $dt = DateTime::createFromFormat('d/m/Y', $fecha);
            $desde = toba::db()->quote($dt->format('Y-m-d'));
        } else {
            $desde = 'null';
        }

        if (isset($parametros['fecha_hasta_respondido'])) {
            $fecha = $parametros['fecha_hasta_respondido'];

            $dt = DateTime::createFromFormat('d/m/Y', $fecha);
            $hasta = toba::db()->quote($dt->format('Y-m-d'));
        } else {
            $hasta = 'null';
        }

        $sql = "
            SELECT
                * 
            FROM
                estimar_cantidad_resultados ($h, $formulario_habilitado, $grupo, $concepto, $elemento, $encuesta, $pregunta, $terminadas, $desde, $hasta, $enc_def, $rta_codigo)
                resultados (respuestas_recibidas bigint)";

        $res = kolla_db::consultar_fila($sql);

        return $res['respuestas_recibidas'];
    }

    function cargar_opciones_tipo_de_grafico()
    {
        return [
            [
                'clave' => 'polarArea',
                'descripcion' => 'Área polar'
            ],
            [
                'clave' => 'bar',
                'descripcion' => 'Barras'
            ],
            [
                'clave' => 'doughnut',
                'descripcion' => 'Donut'
            ],
            [
                'clave' => 'line',
                'descripcion' => 'Lineal'
            ],
            [
                'clave' => 'radar',
                'descripcion' => 'Radar'
            ],
            [
                'clave' => 'pie',
                'descripcion' => 'Torta'
            ]
        ];
    }

    //-----------------------------------------------------------------------------------
    //---- cuadro_dinamico --------------------------------------------------------------
    //-----------------------------------------------------------------------------------

    function mostrar_cuadro_dinamico()
    {
        $mostrar_en_pantalla = $this->s__form_definicion['mostrar_en_pantalla'] ?? false;

        return isset($this->s__reporte) && $mostrar_en_pantalla;
    }

    function conf__cuadro_dinamico(toba_ei_cuadro $cuadro)
    {
        if (!isset($this->s__form_definicion)) { // Si no se filtró nada, no se genera el reporte
            return;
        }
        
        $cantidad = $this->get_respuestas_recibidas_cantidad($this->get_filtro_config());
        if($cantidad == 0){
            toba::notificacion()->agregar("No hay respuestas suficientes para generar el/los reporte/s");
            return;
        }

        if(!isset($this->s__reporte)){
            kolla::logger()->info("****** GENERO EL REPORTE ******");
            $this->generar_reporte();
        }
        

        if ($this->mostrar_cuadro_dinamico()) {
            $headers = $this->s__reporte->get_columnas_reporte_encuestado();
            // Se quita la columna agregada por obligación
            $cuadro->eliminar_columnas(['columna']);

            $columnas = [];
            foreach ($headers as $clave => $titulo) :
                switch ($clave) {
                    case 'terminado':
                        $col = ['clave' => $clave, 'titulo' => $titulo, 'formateo' => 'checkbox', 'estilo' => 'col-cen-s1'];
                        break;
                    case 'fecha_terminado':
                        $col = ['clave' => $clave, 'titulo' => $titulo, 'formateo' => 'fecha', 'estilo' => 'col-cen-s1'];
                        break;
                    default:
                        $col = ['clave' => $clave, 'titulo' => $titulo];
                        break;
                }

                $columnas[] = $col;
            endforeach;

            $cuadro->agregar_columnas($columnas);

            $datos = $this->s__reporte->get_data();

            if (!empty($datos)) {
                $cuadro->set_datos($datos);
                $cuadro->set_titulo("Código para descarga posterior del reporte: <strong>{$this->s__reporte->get_id_archivo()}</strong>");
            }
        }
        
    }

    function generar_reporte()
    {
        $datos = $this->s__form_definicion;

        switch ($datos['tipo']):
            case 'E':
                $this->s__reporte = new reportes_kolla_encuestado($this->get_filtro_config(), $datos['mostrar_en_pantalla']);
                break;
            case 'R':
                $this->s__reporte = new reportes_kolla_pregunta($this->get_filtro_config(), $datos['mostrar_en_pantalla']);
                break;
            case 'C':
                $this->s__reporte = new reportes_kolla_conteo($this->get_filtro_config(), $datos['mostrar_en_pantalla']);
                $this->s__reporte->set_usar_fuente_sql(true); // Forzar el uso de la fuente SQL para el reporte de conteo
                break;
        endswitch;

        $this->s__reporte->generar_reporte();

        $id_reporte = $this->s__reporte->get_id_archivo();
        if (!is_null($id_reporte)) {
            $nombre_archivo = $this->s__reporte->get_nombre_archivo();

            toba::memoria()->set_dato('nombre_archivo', $nombre_archivo);

            toba::notificacion()->agregar("El reporte se exportó correctamente. Podrá descargar el archivo desde <strong>Recuperación > Descargar archivos de resultados</strong> utilizando el siguiente código: <strong>{$id_reporte}</strong>.", 'info');

            // Genero el link para que pueda descargar el reporte
            $link = toba::vinculador()->get_url(
                'kolla',
                44000001,
                [],
                ['celda_memoria' => 'descarga_directa', 'menu' => false]
            );

            toba::notificacion()->agregar("También puede descargarlo de manera directa <strong><a href='$link'  target='_blank'>haciendo click aquí.</a></strong>", 'info');
        } else {
            toba::notificacion()->agregar('No se exportaron resultados.', 'warning');
        }
    }

    //-----------------------------------------------------------------------------------
    //---- Gráficos ---------------------------------------------------------------------
    //-----------------------------------------------------------------------------------

    function get_tipo_grafico()
    {
        if (isset($this->s__form_definicion) && array_key_exists('tipo_grafico', $this->s__form_definicion)) {
            return $this->s__form_definicion['tipo_grafico'];
        } else {
            return false;
        }
    }

    function get_datos_grafico()
    {
        if ($this->s__form_definicion['tipo'] == 'C' && $this->s__form_definicion['visualizacion_grafica'] == 1) {
            return $this->agrupar_registros($this->s__reporte->get_data());
        } else {
            return null;
        }
    }

    function agrupar_registros(array $registros)
    {
        $resultado = [];

        foreach ($registros as $registro) :
            // Creo una clave única basada en las columnas a agrupar
            $clave = $registro['encuesta_nombre'] . '_' . $registro['concepto_nombre'] . '_' . $registro['elemento_nombre'] . '_' . $registro['bloque_nombre'] . '_' . $registro['pregunta_nombre'];

            // Si la clave no existe en el resultado entonces la agrego, sino agrego la respuesta
            if (!isset($resultado[$clave])) {
                $resultado[$clave] = [
                    'encuesta_nombre' => $registro['encuesta_nombre'],
                    'concepto_nombre' => $registro['concepto_nombre'],
                    'elemento_nombre' => $registro['elemento_nombre'],
                    'bloque_nombre' => $registro['bloque_nombre'],
                    'pregunta_nombre' => $registro['pregunta_nombre']
                ];
                $resultado[$clave]['respuesta_valor'] = $registro['respuesta_valor'];
                $resultado[$clave]['cantidad_elegidas'] = $registro['cantidad_elegidas'];
            } else {
                $resultado[$clave]['respuesta_valor'] .= '|' . $registro['respuesta_valor'];
                $resultado[$clave]['cantidad_elegidas'] .= '|' . $registro['cantidad_elegidas'];
            }
        endforeach;

        // Convierto el resultado a un arreglo de valores
        return array_values($resultado);
    }
}
