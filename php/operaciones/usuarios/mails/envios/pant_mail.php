<?php
class pant_mail extends toba_ei_pantalla
{
	function generar_layout()
	{
		$this->dep('form_mail')->generar_html();
	}
    
    
    protected function generar_toc_wizard()
	{
		parent::generar_toc_wizard();
	}

}

?>