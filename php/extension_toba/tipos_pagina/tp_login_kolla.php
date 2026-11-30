<?php

class tp_login_kolla extends toba_tp_logon
{
    
    function fin_encabezado_html()
    {
        echo "<link rel='stylesheet' href=". toba_recurso::link_css_proyecto("toba.css").">";
        echo \toba::output()->get('PaginaNormal')->getPostEncabezadoHtml();
    }

    function inicio_barra_superior() 
    {
        $logo = toba_recurso::imagen_proyecto('logo-kolla-instalador.png');

        $salida = "<div class='push'> <div>";
        $salida .= "<div class='text-center'>";
        $salida .= "<div class='img-responsive login-titulo text-center'>";
        $salida .= "	<img alt='' src='$logo'>";
        $salida .= "</div>";
        echo $salida;
    }

    function pre_contenido()
    {
        echo "<div class='text-center col-xs-offset-2 col-xs-8 col-sm-offset-3 col-sm-6 col-md-offset-4 col-md-4'>";
    }

    function footer() 
    {
        if (toba::config()->existe_valor('proyecto', 'proyecto', 'version')) {
            $version = toba::config()->get_parametro('proyecto', 'proyecto', 'version');;
        } else {
            $version = "Beta";
        }

        $salida = "</div>";
        $salida .= "<footer class='footer navbar navbar-fixed-bottom'>";
        $salida .= "<div class='col-md-12 text-center'>
				    Desarrollado por <strong><a href='http://www.siu.edu.ar'class='footer_skin'>SIU-CIN</a> &nbsp; · &nbsp; <b>Versión</b> ". $version ."
				    <div class='col-md-12'>
					</strong> 2005 - ".date("Y")."
				</div>
			</div>
			</footer>";
        
        echo $salida;
    }
}
?>