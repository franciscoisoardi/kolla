<?php

class reportes_kolla_pregunta extends reportes_kolla 
{

    private $columnas_reporte_pregunta = [
        'encuesta_nombre'   => 'Encuesta',
        'concepto_nombre'   => 'Concepto Evaluado',
        'elemento_nombre'   => 'Elemento evaluado',
        'elemento_externo'  => 'Código de origen del elemento',
        'bloque_nombre'     => 'Bloque',
        'pregunta'          => 'Código de Pregunta',
        'pregunta_nombre'   => 'Pregunta',
        'respuesta_valor'   => 'Valor de Respuesta',
        'usuario'           => 'Usuario',
        'respondido_por'    => 'Respondido por'
    ];

    public function __construct($filtro, $pantalla=false)
    {
        parent::__construct($filtro, RESULTADOS_PREGUNTA, $pantalla);
    }

    public function generar_reporte()
    {
        // Obtener datos de habilitación
        $this->get_datos_habilitacion();
        $this->generar_reporte_pregunta();
    }
    
    public function generar_reporte_pregunta(){
        
        $formularios = $this->get_formularios_habilitados();
        
        $tipo = $this->get_tipo_reporte();
        $nombre = date('Ymd-Hi')."_descarga_". $tipo . time() . ".zip"; //Cada reporte define el nombre del zip
        if ($this->crear_zip($nombre)) {
            
            $archivos_temporales = [];
            
            foreach ($formularios as $d) {
                //unset($this->id_archivo);
                
                $this->filtro['formulario_habilitado'] = $d['formulario_habilitado'];
                $datos = $this->generar_reporte_pregunta_habilitacion();
                
                if (trim($datos) !== "") {
                    
                    
                    // 1. Guardar en archivo temporal en disco
                    $temp_file = toba::proyecto()->get_path_temp() . '/' . uniqid('rep_', true) . '.txt';
                    file_put_contents($temp_file, $datos);
                    // 2. Agregar al ZIP desde el archivo temporal
                    $descripcion = mb_convert_encoding($d['descripcion_grupo_concepto'], 'UTF-8', 'ISO-8859-1');
                    $nombre_arch_en_zip = date('Ymd-Hi') . $tipo . 'h' . $this->filtro['habilitacion'] . '_' . $descripcion . '.txt';
                    $this->zip->addFile($temp_file, $nombre_arch_en_zip);
                    
                    $archivos_temporales[] = $temp_file;
                    
                } else {
                    kolla::logger()->error("No se obtuvieron resultados para el formulario {$d['formulario_habilitado']}");
                }
                
            }
            
            // 4. Cerrar el ZIP y borrar temporales
            if ($this->cerrar_zip()) {
                foreach ($archivos_temporales as $tmp) {
                    if (file_exists($tmp)) {
                        unlink($tmp);
                    }
                }
                $this->registrar_reporte_en_bd($nombre, $this->id_formulario_habilitado);
            } else {
                kolla::logger()->error("Error al cerrar e inscribir el archivo ZIP: {$nombre}");
            }
        }
        
    }

    //--------------------------------------------
    //-- METODOS PARA REPORTES DE HABILITACION ---
    //--------------------------------------------

    public function generar_reporte_pregunta_habilitacion()
    {
        $this->agregar_columnas_array($this->columnas_reporte_pregunta);

        if ($this->filtro['codigos']) {
            $this->agregar_columna('respuesta_codigo', 'Código de respuesta');
        }

        /*
        if ($this->tiene_conceptos)
        {
            $this->agregar_columna('concepto_nombre', 'Concepto Evaluado');
            $this->agregar_columna('elemento_nombre', 'Elemento evaluado');
            if ($this->externa && $this->filtro['codigos_externos']) {
                $this->agregar_columna('elemento_externo', 'Código del elemento');
            }
        }*/

        if (!$this->tiene_conceptos) {
            $this->quitar_columna('concepto_nombre');
            $this->quitar_columna('elemento_nombre');
        }

        if (!$this->externa || !$this->filtro['codigos_externos']) {
            $this->quitar_columna('elemento_externo');
        }

        //invocar consulta
        $select = "
            concepto,
            orden_encuesta,
            elemento,
            orden_bloque,
            orden_pregunta,
            respondido_formulario, 
            encuesta_nombre,
            concepto_nombre,
            elemento_nombre,
            elemento_externo,
            bloque_nombre,
            pregunta,
            pregunta_nombre,
            respuesta_valor,
            respuesta_codigo,
            usuario,
            respondido_por";
            
        $order_by = "
            ORDER BY
                concepto,
                orden_encuesta,
                elemento,
                orden_bloque,
                orden_pregunta,
                respondido_formulario";

        /**
         * Para el reporte por pregunta y respuesta obtenida se fuerza la selección "solo respondidas"
         * Esto se hace porque este reporte por naturaleza no muestra preguntas sin respuesta,
         * sin embargo cuando la respuesta tiene espacios vacíos cargados puede ocurrir que aparezcan las filas vacías en el reporte
         */
        
        $this->filtro['respondidas'] = 'R';

        $datos = $this->obtener_respuestas_formulario_habilitado($select, $order_by);
        $this->set_data($datos);
        return $this->obtener_reporte_texto();
    }

}
