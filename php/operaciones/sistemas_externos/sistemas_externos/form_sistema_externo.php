<?php
class form_sistema_externo extends toba_ei_formulario
{

	//-----------------------------------------------------------------------------------
	//---- JAVASCRIPT -------------------------------------------------------------------
	//-----------------------------------------------------------------------------------

	function extender_objeto_js()
	{		
		echo "
			//---- Procesamiento de EFs -------------------------------- 
            
            const replaceSpecialChars = (str) => {
                return str.normalize('NFD').replace(/[\u0300-\u036f]/g, '') // Remove accents
                    .replace(/([^\w]+|\s+)/g, '_') // Replace space and other characters by hyphen
                    .replace(/\-\-+/g, '_')	// Replaces multiple hyphens by one hyphen
                    .replace(/(^-+|-+$)/g, ''); // Remove extra hyphens from beginning or end of the string
            }
            
			{$this->objeto_js}.evt__nombre__procesar = function(es_inicial)
			{
				var conexion = this.ef('nombre').get_estado();
				var usuario  = this.ef('usuario').get_estado();
                
				if (this.ef('nombre').tiene_estado()) {
                    conexion = replaceSpecialChars(conexion);
                    
					usuario  = 'ue_' + conexion.toLowerCase();
					this.ef('usuario').set_estado(usuario);
				}
			}
		";
	}
}

?>