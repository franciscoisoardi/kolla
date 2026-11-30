<?php


class formulario_clave extends toba_ei_formulario
{
	function generar_layout()
	{
        echo '<div class="row">';
            $this->generar_html_ef('clave_actual');
        echo '</div>';
        
        echo '<hr></hr>';
        
        echo '<div class="row">';
            $this->generar_html_ef('clave_nueva');
        echo '</div>';
	}
	
}