<?php

class config_visualizar_form_definicion extends formulario_controlador_config
{

	public function __construct($id_formulario_atributo)
	{
		$this->planilla = $this->obtener_planilla_form_atributo($id_formulario_atributo);
	}
		
	private function obtener_planilla_form_atributo($formulario)
	{
		$estructura = consultas_formularios::get_formulario_estructura($formulario);
		
		if (empty($estructura)) {
			return [];
		}

		$this->texto_preliminar = $estructura[0]['texto_preliminar'];
		$nombre = $estructura[0]['nombre'];

		$planilla = [];

		foreach ($estructura as $fila) :
			$planilla[] = [
				'formulario_nombre' => $nombre, 
				'fhd' => null,
				'encuesta' => $fila['encuesta'], 
				'elemento' => " [{$fila['tipo_elemento']}]",
				'orden' => $fila['orden']
			];
		endforeach;

		return $planilla;
	}
	
	protected function get_texto_preliminar()
	{
		return $this->texto_preliminar;
	}
	
}
?>