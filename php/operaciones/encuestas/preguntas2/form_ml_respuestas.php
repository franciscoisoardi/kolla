<?php
class form_ml_respuestas extends kolla_ei_formulario_ml
{
	function extender_objeto_js()
	{
		echo "
		
        //---- Eventos ---------------------------------------------
		
        var es_inicial = false;

		{$this->objeto_js}.evt__cargar_sel_exclusiva = function(es_inicial = false)
		{
            this.es_inicial = es_inicial;
            var ml_respuestas = this.filas();
            var opciones = [];

            if (ml_respuestas.length == 0) {
                this.controlador.ajax('setear_descripcion', opciones, this, this.setear_opciones);
                return false;
            }
            
            for (id_resp in ml_respuestas) {
                var respuesta = this.ef('respuesta').ir_a_fila(ml_respuestas[id_resp]).get_estado();
                opciones.push(respuesta);
            }

            this.controlador.ajax('setear_descripcion', opciones, this, this.setear_opciones);
            return false;
		}
		
        {$this->objeto_js}.setear_opciones = function(datos)
		{
            this.controlador.dependencia('form_respuesta_exclusiva').ef('respuesta').set_opciones(datos);
            
            if (this.es_inicial) {
                document.activeElement.blur();
                document.body.click();
                this.controlador.dependencia('form_pregunta').ef('nombre').seleccionar();
            } else {
                this.controlador.dependencia('form_respuesta_exclusiva').ef('respuesta').resetear_estado();
            }
		}
		
		";
	}

}
?>