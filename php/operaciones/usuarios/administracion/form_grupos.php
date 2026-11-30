<?php

class form_grupos extends toba_ei_formulario
{
	function extender_objeto_js()
	{
		echo "
        
		//---- Procesamiento de EFs --------------------------------
		
		{$this->objeto_js}.evt__unidad_gestion__procesar = function(es_inicial)
		{
            if (!es_inicial) {
                this.set_evento(new evento_ei('recargar', false, false ));
            }
		}
        
		";
	}

}
?>