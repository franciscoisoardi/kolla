<?php

class form_usuarios_archivo extends toba_ei_formulario
{
	//-----------------------------------------------------------------------------------
	//---- JAVASCRIPT -------------------------------------------------------------------
	//-----------------------------------------------------------------------------------

	function extender_objeto_js()
	{
		echo "
		//---- Procesamiento de EFs --------------------------------
		
		{$this->objeto_js}.evt__grupo_existente__procesar = function(es_inicial)
		{
			if (this.ef('grupo_existente').get_estado() == 1) {
				this.ef('grupo').mostrar();
				this.ef('grupo_nombre').ocultar(true);
				this.ef('grupo_descripcion').ocultar(true);
			} else {
				this.ef('grupo').ocultar(true);
				this.ef('grupo_nombre').mostrar();
				this.ef('grupo_descripcion').mostrar();
			}
		}
		";
	}

}
?>