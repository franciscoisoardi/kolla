<?php

    $fila = toba::memoria()->get_parametro('fila');
    $seleccion = toba_ei_cuadro::recuperar_clave_fila('40000484', $fila);
    $habilitacion = $seleccion['habilitacion'];
    $formulario_habilitado = $seleccion['formulario_habilitado'];
    $protocolo = toba_http::get_protocolo();
    $nombre_servidor = toba_http::get_nombre_servidor();
    $param_kolla = toba_parametros::get_redefinicion_parametro('kolla', 'url', false);
    $url_form_hab_pub = $protocolo.$nombre_servidor.$param_kolla.'/responder?h='.$habilitacion.'&f='.$formulario_habilitado;

    if (empty($seleccion)) {
        return;
    }

    $nombre_archivo = 'qr_codigo_'.uniqid();
    $builder_codigo_qr = new builder_codigo_qr($url_form_hab_pub, $nombre_archivo);
    $builder_codigo_qr->generar_codigo_qr();
    $src = $builder_codigo_qr->get_recurso_imagen_temp();

    echo $builder_codigo_qr->get_tag_html_imagen($src, $nombre_archivo);
