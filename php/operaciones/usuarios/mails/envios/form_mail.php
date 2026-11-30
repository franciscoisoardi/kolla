<?php
class form_mail extends toba_ei_formulario
{
	
	//-----------------------------------------------------------------------------------
	//---- JAVASCRIPT -------------------------------------------------------------------
	//-----------------------------------------------------------------------------------

	function extender_objeto_js()
	{
		echo "
		//---- Procesamiento de EFs --------------------------------
		
		{$this->objeto_js}.evt__nota_al_pie__procesar = function(es_inicial)
		{
		    if (this.ef('nota_al_pie').get_estado() == \"S\" ) {
		        this.ef('nota_al_pie_contenido').mostrar();
		    } else {
		        this.ef('nota_al_pie_contenido').ocultar();
		    }
		} 
		";
	}

	function generar_layout()
	{
		$this->generar_html_ef('nombre');
		$this->generar_html_ef('from');
		$this->generar_html_ef('asunto');
		$this->generar_html_ef('parametros');
		$this->generar_html_ef('contenido');
		$this->generar_html_ef('nota_al_pie');
		$this->generar_html_ef('nota_al_pie_contenido');
		$this->generar_html_ef('divisor_adjuntos');
		$this->generar_html_ef('archivo1');
		$this->generar_html_ef('archivo2');
		$this->generar_html_ef('archivo3');
		$this->generar_html_ef('divisor_config');
        
        echo '<span class="alert alert-info" style="display: inline-block; margin: 5px 0;">Estas configuraciones están disponibles siempre y cuando se haya elegido una habilitación en el primer paso. El mensaje y los enlaces generados únicamente se enviarán por mail a los usuarios habilitados para responder dicha habilitación.</span>';
        
		$this->generar_html_ef('permite_login_automatico');
		$this->generar_html_ef('generar_shorcut_encuesta');
	}

}
?>