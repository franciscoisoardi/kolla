<?php

use SIU\Kolla\ManejadorSalidaKolla\kolla_factory;
use SIU\Kolla\ManejadorSalidaKolla\kolla_config;

class kolla_ejecucion implements toba_interface_contexto_ejecucion 
{ 
    
	function conf__inicial()
	{
		if (isset($_GET[apex_sesion_qs_finalizar]) && ($_GET[apex_sesion_qs_finalizar] == 1)) {
			session_destroy();
            toba::vinculador()->navegar_a(toba::proyecto()->get_id(), 12000094);
		}
        
        // Configuración global para todos los ef_html
        toba_ef_html::set_global_cfg_file('/kolla_ckeditor_config.js');
        toba_ef_html::set_skin('moono-lisa');
        
        // Si vincula con Araí, no permito cambiar contraseña
        if (toba::instalacion()->vincula_arai_usuarios()) {
            toba::proyecto()->quitar_item_menu(40000101);
            
            // Si además es encuestado, quito la carpeta "Usuarios" sino da error
            if (in_array('encuesta', toba::usuario()->get_perfiles_funcionales())) {
                toba::proyecto()->quitar_item_menu(200000010);
            }
        }
        
        $this->bootstrap_config_kolla();
        $this->conf_login_con_token();
		
		require_once('extension_toba/init.php');
		init::inicializar();
	}

	function conf__final() {}
    
    private function conf_login_con_token()
    {
        if (toba::memoria()->get_parametro('token')) {
            $autenticacion = new kolla_autenticacion_jwt();
            toba::manejador_sesiones()->set_autenticacion($autenticacion);
            
            toba::memoria()->set_dato('kolla_token_jwt', toba::memoria()->get_parametro('token'));
        }
    }
    
    private function bootstrap_config_kolla()
    {
        //Cambio el manejador de salida en runtime
		$bootstrap_config = new kolla_factory();
		toba::output()->registrarServicio($bootstrap_config);
		
		kolla_config::setMainColor('#cc0000');
		kolla_config::setLogoLogin(toba_recurso::imagen_proyecto('logo-kolla-instalador.png', false));
		kolla_config::setLogoEspera(toba_recurso::imagen_proyecto('logo-kolla-iso2.png', false));
		kolla_config::setLogoNombre(toba_recurso::imagen_proyecto('kolla_nombre.png', false));
		kolla_config::setIsoLogo(toba_recurso::imagen_proyecto('logo-kolla-iso2.png', false));
		kolla_config::setCorteControl0("rgb(193,128,132)");
		kolla_config::setCorteControl1("rgb(255,230,190)");
		kolla_config::setCorteControl2("rgb(207,207,207)");
    }

}
?>
