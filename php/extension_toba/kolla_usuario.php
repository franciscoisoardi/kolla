<?php

class kolla_usuario extends toba_usuario_basico
{
	protected $doc_tipo;
	protected $doc_numero;
	
	//---- API agregada de usuario KOLLA ------------------------------------------
	
	function get_doc_tipo()
	{
		return $this->doc_tipo;
	}
	
	function get_doc_numero()
	{
		return $this->doc_numero;
	}
	
}

?>