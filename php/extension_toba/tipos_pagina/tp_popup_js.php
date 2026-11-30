<?php
class tp_popup_js extends toba_tp_popup{
    
    function post_contenido()
    {
        parent::post_contenido();
        echo toba_js::incluir(toba_recurso::url_proyecto()."/js/kolla.js");
    }
}