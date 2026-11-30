<?php
class pant_login_kolla extends toba_ei_pantalla
{
	function generar_layout()
	{
		if ($this->existe_dependencia('seleccion_usuario')) {
			$this->dep('seleccion_usuario')->generar_html();
		}
		echo '<div>';		
		if ($this->existe_dependencia('datos')) {
			echo "<div>";
			$this->dep('datos')->generar_html();
			echo '</div>';
		} 
		if ($this->existe_dependencia('openid')) {
			echo "<div>";
			$this->dep('openid')->generar_html();
			echo '</div>';
		}
		if ($this->existe_dependencia('cas')) {
			echo "<div>";
			$this->dep('cas')->generar_html();
			echo '</div>';
		}		
		echo '</div>';
	}

}

?>