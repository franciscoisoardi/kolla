<?php

class tp_normal_sticky extends kolla_tp_basico 
{    
    
    public function estilos_css()
    {
        echo  "<link rel='stylesheet' href='css/sticky.css'>";

        parent::estilos_css();
    }
    
    public function footer()
    {
        parent::footer();

        echo toba_js::incluir(toba_recurso::url_proyecto().'/js/StickyButtonScript.js');
    }
}