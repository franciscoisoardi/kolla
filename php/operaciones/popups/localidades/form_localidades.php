<?php
class form_localidades_popup extends toba_ei_formulario
{
	//-----------------------------------------------------------------------------------
	//---- JAVASCRIPT -------------------------------------------------------------------
	//-----------------------------------------------------------------------------------
	function extender_objeto_js()
	{		
		$input = toba::memoria()->get_parametro('ef_popup');
		$input_desc = $input . '_desc' ;
		echo "
		{$this->objeto_js}.evt__guardar = function()
		{
			var valor = this.ef('localidad').valor();
			var campo = this.ef('localidad').input();
			var id = campo.selectedIndex;
			var opcion = campo.options[id].text;
			if(opener.document.formulario_toba.$input) {
				opener.document.formulario_toba.$input.value = valor;
				opener.document.formulario_toba.$input_desc.value = opcion;
				window.close();
			}else{
				alert('Error!');
			}			
		}				
		
		{$this->objeto_js}.evt__cancelar = function()
		{
			window.close();
		}
		";		
	}
}
?>