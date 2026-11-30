<?php
class form_respuesta_exclusiva extends toba_ei_formulario
{
    //-----------------------------------------------------------------------------------
    //---- JAVASCRIPT -------------------------------------------------------------------
    //-----------------------------------------------------------------------------------

	function extender_objeto_js()
	{
		$mensaje_error = 'La cantidad mínima de opciones a seleccionar será borrada porque contradice tener una opción exclusiva.';
		        
        echo "

        //---- Validacion de EFs -----------------------------------

        {$this->objeto_js}.evt__validar_datos = function()
        {
            if (!this.ef('respuesta').tiene_estado()) {
                return true;
            }

            var tiene_minimo_sel  = this.controlador.dependencia('form_pregunta').ef('minimo_selecciones').tiene_estado();
            var estado_minimo_sel = this.controlador.dependencia('form_pregunta').ef('minimo_selecciones').get_estado();
            
            if (tiene_minimo_sel && (estado_minimo_sel > 1)) {
            
                //Resetea el estado del campo 'minimo_selecciones', alerta y falla la validación
                this.controlador.dependencia('form_pregunta').ef('minimo_selecciones').resetear_estado();
                alert('$mensaje_error');
                return false;
            }
            
            return true;
        }

		//---- Procesamiento de EFs --------------------------------
		
		{$this->objeto_js}.evt__respuesta__procesar = function(es_inicial)
		{
            if (es_inicial) {
                this.controlador.dependencia('ml_respuestas').evt__cargar_sel_exclusiva(true);
            }
		}
		";
	}


}
?>