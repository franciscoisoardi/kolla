<?php

class kolla_tp_basico extends toba_tp_normal
{
	protected function info_version() {}
	
	public function footer()
    {
		$inst = toba::consulta_php('consultas_mgi')->get_institucion();
		$nombre_institucion = empty($inst) ? 'No definida' : $inst[0]['nombre'];
		$conexion = toba::consulta_php('consultas_usuarios')->get_ultima_conexion(toba::usuario()->get_id());
		$fecha = ($conexion) ? new DateTime($conexion['ingreso']):'< Sin datos >';
		$fecha_header = ($conexion) ? $fecha->format("d/m/Y H:i:s"):$fecha;
		
		$salida = "
            <footer class='main-footer'>
		        <div class='row'>
                    <div class='pull-right hidden-xs col-md-1'>
                        <b>Version</b> ". \toba::proyecto()->get_version() ."
                    </div>
                    <div class='pull-right hidden-xs col-md-2'>
                        Desarrollado por <strong> <a href='http://www.siu.edu.ar'class='footer_skin'> SIU</a>.</strong> 2005 - ".date("Y")."
                    </div>
                    <div class='col-md-2 hidden-xs'><b>Última Conexión: </b>$fecha_header</div>";

		if (!empty($inst)) {
		    $salida .= "<div class='col-md-7 text-center'>$nombre_institucion";
		}
					
		$salida .="</div>
			         </footer>";
		echo $salida;

		echo toba_js::incluir(toba_recurso::url_proyecto()."/js/kolla.js");		
	}
	
}
?>