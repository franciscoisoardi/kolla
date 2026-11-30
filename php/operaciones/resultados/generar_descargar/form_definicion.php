<?php
class form_definicion_resultados extends toba_ei_formulario
{
	//-----------------------------------------------------------------------------------
	//---- JAVASCRIPT -------------------------------------------------------------------
	//-----------------------------------------------------------------------------------

	function extender_objeto_js()
	{
		echo "

		//---- Procesamiento de EFs --------------------------------

		{$this->objeto_js}.evt__formulario_habilitado__procesar = function(es_inicial)
		{
			this.calcular_respuestas_recibidas(es_inicial);
		}

		{$this->objeto_js}.evt__fecha_desde_respondido__procesar = function(es_inicial)
		{
			this.calcular_respuestas_recibidas(es_inicial);
		}

		{$this->objeto_js}.evt__fecha_hasta_respondido__procesar = function(es_inicial)
		{
			this.calcular_respuestas_recibidas(es_inicial);
		}

		{$this->objeto_js}.calcular_respuestas_recibidas = function(es_inicial)
		{
			if (!es_inicial && this.ef('formulario_habilitado').tiene_estado()) {
				var opciones = {};

				opciones.formulario_habilitado = this.ef('formulario_habilitado').get_estado();

				if (this.ef('fecha_desde_respondido').tiene_estado()) {
					opciones.fecha_desde_respondido = this.ef('fecha_desde_respondido').get_estado();
				}

				if (this.ef('fecha_hasta_respondido').tiene_estado()) {
					opciones.fecha_hasta_respondido = this.ef('fecha_hasta_respondido').get_estado();
				}

				this.controlador.ajax('get_respuestas_recibidas', opciones, this, this.set_respuestas_recibidas);
			}
		}

		{$this->objeto_js}.set_respuestas_recibidas = function(cantidad)
		{
            if(cantidad == 0)
                this.desactivar_boton('descargar');
            else
                this.activar_boton('descargar');
			this.ef('respuestas_recibidas').set_estado(cantidad);
		}

		{$this->objeto_js}.evt__tipo__procesar = function(es_inicial)
		{
			switch (this.ef('tipo').get_estado()) {
				case 'E':
					this.ocultar_combos();
					this.ef('explicacion_opcion').set_estado('<strong><i>Se muestra una fila por cada usuario que respondi&oacute, con sus respectivas respuestas.</i></strong><br><br>');
					break;
				case 'R':
					this.ocultar_combos();
					this.ef('explicacion_opcion').set_estado('<strong><i>Se muestra una fila por cada pregunta y respuesta de cada usuario.</i></strong><br><br>');
					break;
				case 'C':
					this.mostrar_combos(es_inicial);
					this.ef('explicacion_opcion').set_estado('<strong><i>Se muestra la cantidad de elecciones para cada pregunta y opci&oacuten de respuesta. Quedan excluidas de este tipo de visualizaci&oacuten las preguntas de tipo abiertas.</i></strong><br><br>');
					break;
				default:
					this.ocultar_combos();
			}
		}

		{$this->objeto_js}.mostrar_combos = function(es_inicial)
		{
			this.ef('visualizacion_grafica').mostrar();
            this.evt__visualizacion_grafica__procesar(es_inicial);
		}

		{$this->objeto_js}.ocultar_combos = function()
		{
			this.ef('visualizacion_grafica').ocultar(true);
            this.ef('tipo_grafico').ocultar(true);
		}

		{$this->objeto_js}.evt__visualizacion_grafica__procesar = function(es_inicial)
		{
            if (this.ef('tipo').get_estado() == 'C' && this.ef('visualizacion_grafica').get_estado() == '1') {
                this.ef('tipo_grafico').mostrar();
            } else {
                this.ef('tipo_grafico').ocultar(true);
            }
		}

		";
	}

}
?>