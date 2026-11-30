<?php

class config_visualizar_encuesta extends formulario_controlador_config
{
	public function __construct($encuesta)
	{
		$this->planilla = $this->obtener_planilla_encuesta_simple($encuesta);
	}
		
	private function obtener_planilla_encuesta_simple($encuesta)
	{
		return [
			[
				'formulario_nombre' => null,
				'fhd' => null,
				'encuesta' => $encuesta,
				'elemento' => null,
				'orden' => 0
			]
		];
	}
	
}
?>