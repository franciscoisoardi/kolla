<?php

class form_pregunta extends toba_ei_formulario
{
    function extender_objeto_js()
    {
        $mensaje_obligatoriedad         = 'es obligatorio.';
        $mensaje_cantidad_maxima        = 'La cantidad máxima de opciones a seleccionar no puede ser cero.';
        $mensaje_cant_min_menor         = 'La cantidad mínima debe ser menor a la cantidad máxima de opciones a seleccionar.';
        $mensaje_cant_min_menor_o_igual = 'La cantidad mínima debe ser menor o igual a la cantidad máxima de opciones a seleccionar.';
        $mensaje_minimo_selecciones = 'La cantidad mínima de opciones a seleccionar será borrada porque contradice tener una opción exclusiva.';

        echo "

            //Uso esta variable para el control de actualizaciones al cambiar estado del componente numero
            //respecto al texto enriquecido (ya que al usar este se oculta un ef y se muestra otro).
            var estado_combo_anterior = 1;

            //Array de estilos con opción exclusiva para validaciones y controles
            const estilos_con_opcion_exclusiva = [4,5,24];

            //---- Procesamiento de EFs --------------------------------

            {$this->objeto_js}.evt__utiliza_datos_tabla__procesar = function(es_inicial)
            {
                
                
                if (this.ef('utiliza_datos_tabla').tiene_estado()) {
                    if (this.ef('utiliza_datos_tabla').get_estado() == 'S') {
                        this.ef('tabla_asociada').mostrar();
                        this.controlador.dependencia('ml_respuestas').eliminar_filas();
                        this.controlador.dependencia('ml_respuestas').ocultar();
                        
                        if (this.controlador.dependencia('form_respuesta_exclusiva')) {
                            //var estado_respuesta_vacia = [respuesta => null, codigo_descripcion => null];
                            //this.controlador.dependencia('form_respuesta_exclusiva').ef('respuesta').set_estado(estado_respuesta_vacia);
                            this.controlador.dependencia('form_respuesta_exclusiva').ocultar();
                        }
                        
                        if (this.controlador.dependencia('form_respuesta')) {
                            this.controlador.dependencia('form_respuesta').ocultar();
                        }
                    } else {
                        this.controlador.dependencia('ml_respuestas').mostrar();
                        var estilo  = this.ef('componente_numero').get_estado();
                        
                        if (this.controlador.dependencia('form_respuesta_exclusiva') && in_array(estilo, estilos_con_opcion_exclusiva)) {
                            this.controlador.dependencia('form_respuesta_exclusiva').mostrar();
                            
                            if (!es_inicial) {
                                this.controlador.dependencia('ml_respuestas').evt__cargar_sel_exclusiva(true);
                            }
                        }
                        
                        if (this.controlador.dependencia('form_respuesta')) {
                            this.controlador.dependencia('form_respuesta').mostrar();
                        }
                            
                        this.ef('tabla_asociada').ocultar(true);
                    }
                } else {
                    this.controlador.dependencia('ml_respuestas').ocultar();
                    this.controlador.dependencia('ml_respuestas').eliminar_filas();
                    
                    if (this.controlador.dependencia('form_respuesta_exclusiva')) {
                        this.controlador.dependencia('form_respuesta_exclusiva').ocultar();
                    }
                    
                    if (this.controlador.dependencia('form_respuesta')) {
                        this.controlador.dependencia('form_respuesta').ocultar();
                    }
                    this.ef('tabla_asociada').ocultar(true);
                }
            }

            {$this->objeto_js}.evt__componente_numero__procesar = function(es_inicial)
            {
                var estilo  = this.ef('componente_numero').get_estado();
                var estilos_tablas_asociadas = [2,3,4,5,17,24,25];  //Que permiten tablas asociadas
                var estilos_visualizacion_horizontal = [2,5];       //Que permiten visualización horizontal
                var estilos_multiples_respuestas = [4,5];           //Que permiten múltiples respuestas
                var estilos_con_opcion_exclusiva = [4,5,24];        //Que permiten tener una opción exclusiva
                var estilos_interruptor = [5];
                var estilos_label = [7,21,22];
                var estilos_con_fecha = [10,16];
                
                if (!in_array(estilo, estilos_label)) {
                    this.ef('ayuda').mostrar();
                    this.ef('expandir_ayuda').mostrar();
                } else {
                    this.ef('ayuda').ocultar();
                    this.ef('expandir_ayuda').ocultar(true);
                }
                
                if (in_array(estilo, estilos_tablas_asociadas)) {
                    this.ef('barra_datos_externos').mostrar();
                    this.ef('utiliza_datos_tabla').mostrar();
                } else {
                    this.ef('barra_datos_externos').ocultar();
                    this.ef('utiliza_datos_tabla').ocultar(true);
                }

                if (in_array(estilo, estilos_visualizacion_horizontal)) {
                    this.ef('visualizacion_horizontal').mostrar();
                } else {
                    this.ef('visualizacion_horizontal').ocultar(true);
                }
                
                if (in_array(estilo, estilos_interruptor)) {
                    this.ef('visualizacion_interruptor').mostrar();
                } else {
                    this.ef('visualizacion_interruptor').ocultar(true);
                }
                
                if (in_array(estilo, estilos_multiples_respuestas) || estilo == 23 ) {
                    this.ef('minimo_selecciones').mostrar();
                    this.ef('maximo_selecciones').mostrar();
                } else {
                    this.ef('minimo_selecciones').ocultar(true);
                    this.ef('maximo_selecciones').ocultar(true);
                }

                if (estilo == 23 ) { //Deslizador
                    // Cambio las etiquetas para ayuda del usuario
                    ef_ = this.ef('minimo_selecciones');
                    elemento = $(ef_.nodo());
                    elemento.find('label').text('Valor mínimo (*)');
                    ef_.set_obligatorio(true);
            
                    ef_ = this.ef('maximo_selecciones');
                    elemento = $(ef_.nodo());
                    elemento.find('label').text('Valor máximo (*)');
                    ef_.set_obligatorio(true);

                    // Muestro el intervalo y seteo por defecto su valor
                    ef_ = this.ef('intervalo_salto')
                    ef_.mostrar();
                    
                    if (!ef_.tiene_estado()) {
                        ef_.set_estado('1');
                    }
                } else {
                    ef_ = this.ef('minimo_selecciones');
                    elemento = $(ef_.nodo());
                    elemento.find('label').text('Cantidad mínima de opciones a seleccionar');
                    ef_.set_obligatorio(false);
                    ef_.resetear_error();
            
                    ef_ = this.ef('maximo_selecciones');
                    elemento = $(ef_.nodo());
                    elemento.find('label').text('Cantidad máxima de opciones a seleccionar');
                    ef_.set_obligatorio(false);
                    ef_.resetear_error();

                    ef_ = this.ef('intervalo_salto')
                    ef_.ocultar(true);
                    ef_.resetear_error();
                }

                if (estilo == 16) {
                    this.ef('pregunta_calculo_anios').mostrar();
                } else {
                    this.ef('pregunta_calculo_anios').ocultar();
                }

                if (estilo == 22) {
                    // Seteo lo que hay en el ef de pregunta al ef de texto enriquecido
                    if (!es_inicial) {
                        this.ef('texto_enriquecido').set_estado(this.ef('nombre').get_estado());
                    }

                    // Hago el cambio de efs
                    this.ef('nombre').ocultar();
                    this.ef('texto_enriquecido').mostrar();
                } else {
                    // Si el anterior era el texto enriquecido, entonces tengo que pasar el
                    // contenido del ef para que se mantenga entre los dos ef.
                    if (estado_combo_anterior == 22) {
                        this.ef('nombre').set_estado(this.ef('texto_enriquecido').get_estado());
                    }

                    // Hago el cambio de efs
                    this.ef('texto_enriquecido').ocultar();
                    this.ef('nombre').mostrar();
                }
                
                if (estilo == 24 || estilo == 25) {
                    this.controlador.dependencia('ml_preguntas').mostrar();
                    //this.controlador.dependencia('ml_respuestas').mostrar();
                    //$('#form_40000396_ml_respuestas_implicito').next().children().eq(0).text('Respuestas - Etiquetas de las columnas');
                } else {
                    this.controlador.dependencia('ml_preguntas').ocultar();
                    this.controlador.dependencia('ml_preguntas').eliminar_filas();
                    //this.controlador.dependencia('ml_respuestas').ocultar();
                    //this.controlador.dependencia('ml_respuestas').eliminar_filas();
                    //$('#form_40000396_ml_respuestas_implicito').next().children().eq(0).text('Respuestas Asociadas');
                }
                
                if (!in_array(estilo, estilos_con_opcion_exclusiva)) {
                    
                    if (this.controlador.dependencia('form_respuesta_exclusiva')) {
                        this.controlador.dependencia('form_respuesta_exclusiva').ocultar();
                    }
                    
                    this.ef('respuesta').ocultar(true);
                } else {
                    
                    if (this.ef('utiliza_datos_tabla').tiene_estado()) {
                        
                        if (this.ef('utiliza_datos_tabla').get_estado() == 'N') {
                            this.controlador.dependencia('form_respuesta_exclusiva').mostrar();
                        } else if (this.ef('tabla_asociada').tiene_estado()) {
                            this.ef('respuesta').mostrar();
                        }
                    }
                }

                if (in_array(estilo, estilos_con_fecha)) {
                    this.ef('fecha_limite_inferior').mostrar();
                    this.ef('fecha_limite_superior').mostrar();
                } else {
                    this.ef('fecha_limite_inferior').ocultar(true);
                    this.ef('fecha_limite_superior').ocultar(true);
                }

                // Actualizo cual es el ultimo estado del combo.    
                estado_combo_anterior = this.ef('componente_numero').get_estado();
                
                {$this->objeto_js}.evt__utiliza_datos_tabla__procesar(es_inicial);
            }

            {$this->objeto_js}.evt__tabla_asociada__procesar = function(es_inicial)
            {
                if (this.ef('tabla_asociada').tiene_estado()) {
                    this.ef('tabla_asociada_codigo').mostrar();
                    this.ef('tabla_asociada_descripcion').mostrar();
                    this.ef('tabla_asociada_orden_campo').mostrar();
                    this.ef('tabla_asociada_orden_tipo').mostrar();
                    
                    var estilo = this.ef('componente_numero').get_estado();

                    if (in_array(estilo, estilos_con_opcion_exclusiva)) {
                        this.ef('respuesta').mostrar();
                    }
                } else {
                    this.ef('tabla_asociada_codigo').ocultar(true);
                    this.ef('tabla_asociada_descripcion').ocultar(true);
                    this.ef('tabla_asociada_orden_campo').ocultar(true);
                    this.ef('tabla_asociada_orden_tipo').ocultar(true);
                    this.ef('respuesta').ocultar(true);
                }
            }

            //---- Validacion de EFs -----------------------------------

            {$this->objeto_js}.evt__tabla_asociada_codigo__validar = function()
            {
                var es_oculto = this.ef('tabla_asociada_codigo').es_oculto();
                var tiene_codigo = this.ef('tabla_asociada_codigo').tiene_estado();
                var tabla_asociada = this.ef('tabla_asociada').get_estado();

                if (tabla_asociada.slice(0, 3) == 'ta_') {
                    return true;
                }

                if (!es_oculto && !tiene_codigo) {
                    this.ef('tabla_asociada_codigo').set_error('$mensaje_obligatoriedad');
                        return false;
                }

                return true;
            }

            {$this->objeto_js}.evt__tabla_asociada_descripcion__validar = function()
            {
                var es_oculto = this.ef('tabla_asociada_descripcion').es_oculto();
                var tiene_descripcion = this.ef('tabla_asociada_descripcion').tiene_estado();
                var tabla_asociada = this.ef('tabla_asociada').get_estado();

                if (tabla_asociada.slice(0, 3) == 'ta_') {
                    return true;
                }

                if (!es_oculto && !tiene_descripcion) {
                    this.ef('tabla_asociada_descripcion').set_error('$mensaje_obligatoriedad');
                    return false;
                }

                return true;
            }

        //---- Procesamiento de EFs --------------------------------

        {$this->objeto_js}.evt__nombre__procesar = function(es_inicial)
        {
            var texto_pregunta = this.ef('nombre').get_estado();
            var resumida = this.ef('descripcion_resumida').get_estado();

            if (resumida == '') {
                this.ef('descripcion_resumida').set_estado(texto_pregunta.substr(0,30));
            }

            return true;
        }
        
        //---- Validacion general ----------------------------------
		
        {$this->objeto_js}.evt__validar_datos = function()
        {
            if (this.ef('minimo_selecciones').tiene_estado() && this.ef('maximo_selecciones').tiene_estado()) {
                if (this.ef('minimo_selecciones').get_estado() == 0) {
                    if (this.ef('maximo_selecciones').get_estado() <= this.ef('minimo_selecciones').get_estado()) {
                        notificacion.agregar('$mensaje_cant_min_menor');
                        return false;		
                    }
                } else {
                    if (this.ef('maximo_selecciones').get_estado() < this.ef('minimo_selecciones').get_estado()) {
                        notificacion.agregar('$mensaje_cant_min_menor_o_igual');
                        return false;		
                    }
                }
            } else if (this.ef('maximo_selecciones').tiene_estado()) {
                if (this.ef('maximo_selecciones').get_estado() == 0) {
                    notificacion.agregar('$mensaje_cantidad_maxima');
                    return false;		
                }
            }

            if (!this.ef('respuesta').tiene_estado()) {
                return true;
            }

            var tiene_minimo_sel  = this.ef('minimo_selecciones').tiene_estado();
            var estado_minimo_sel = this.ef('minimo_selecciones').get_estado();
            
            if (tiene_minimo_sel && (estado_minimo_sel > 1)) {
            
                //Resetea el estado del campo 'minimo_selecciones', alerta y falla la validación
                this.ef('minimo_selecciones').resetear_estado();
                alert('$mensaje_minimo_selecciones');
                return false;
            }

            return true;
        }

        ";
    }

}
?>