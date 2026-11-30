<?php

class reportes_kolla_encuestado extends reportes_kolla
{
    /**
     * @return worker_reportes
     */
    private $worker = null;
    
    
    
    public function __construct($filtro, $pantalla = false)
    {
        $this->habilitacion = toba::db()->quote($filtro['habilitacion']);
        parent::__construct($filtro, RESULTADOS_ENCUESTADO, $pantalla);
        
    }

    public function generar_reporte()
    {
        // Obtener datos de habilitación
        $this->get_datos_habilitacion();
        $this->generar_reporte_worker();
    }

    public function generar_reporte_worker()
    {
        $filtros = array_filter(
            [
                'fecha_desde_respondido' => $this->filtro['fecha_desde_respondido'] ?? null,
                'fecha_hasta_respondido' => $this->filtro['fecha_hasta_respondido'] ?? null,
            ],
            static fn($value) => $value !== null
            );
         
        $formularios = $this->get_formularios_habilitados();
        
        $tipo = $this->get_tipo_reporte();
        $nombre = date('Ymd-Hi')."_descarga_". $tipo . time() . ".zip"; //Cada reporte define el nombre del zip
        
        if ($this->crear_zip($nombre)) {
            
            $archivos_temporales = [];
            
            foreach ($formularios as $d) {
                //unset($this->id_archivo);
                
                // Mantener la propiedad $this->worker para que la usen los métodos de la clase
                $this->worker = new worker_reportes($d['formulario_habilitado'], $filtros);
                $this->worker->get_encabezado();
                
                $datos = $this->worker->run();
                
                if (trim($datos) !== "") {
                    
                    $this->generar_columnas_reporte_encuestado_habilitacion($this->filtro);
                    $contenido = $this->obtener_reporte_texto();
                    
                    // 1. Guardar en archivo temporal en disco
                    $temp_file = toba::proyecto()->get_path_temp() . '/' . uniqid('rep_', true) . '.txt';
                    file_put_contents($temp_file, $contenido);
                    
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
        
        
        
        
        return $nombre;
        
    }

    /**
     * Modifico el base
     * {@inheritDoc}
     * @see reportes_kolla::obtener_reporte_texto()
     */
    public function obtener_reporte_texto()
    {
       
        $content = $this->get_encabezado_txt(). PHP_EOL;
        $content .= $this->worker->get_data();

        return $content;
    }
    

    public function generar_columnas_reporte_encuestado_habilitacion()
    {
        $encabezados = $this->worker->get_encabezado();

        foreach ($encabezados as $clave => $header) {
            $h = $header == "-1" ? "Id" : $header;
            $this->agregar_columna($clave, $h);
        }

        // Se agregan columnas con información basica
        $this->generar_columnas_base_reporte_encuestado_habilitacion();
    }

    public function generar_columnas_base_reporte_encuestado_habilitacion()
    {
        // usuario -> columna precargada
        $this->agregar_columna('usuario', 'Usuario');
        //chequear si se desea agregar la columna de respondida por o no
        if (isset($this->filtro['respondida_por']) && $this->filtro['respondida_por']) {
            $this->agregar_columna('respondida_por', 'Respondida por');
        }
        //si se pidieron todas las respuestas sin importar el grado de avance, agregamos una columna para informar el estado
        if (isset($this->filtro['terminadas']) && ($this->filtro['terminadas'] == 'T')) {
            $this->agregar_columna('terminado', 'Finalizada');
            $this->agregar_columna('fecha_terminado', 'Fecha Finalizada');
        }
    }
    
    public function get_encabezado_txt(){
        $nombres = [];
        foreach ($this->get_headers() as $key => $value){
            $nombres[] = str_replace(array("\r", "\n"), ' ', $value);
        }
        return implode('|', $nombres). PHP_EOL;
    }

}
