<?php

    $fila = toba::memoria()->get_parametro('fila');
    $seleccion = toba_ei_cuadro::recuperar_clave_fila('45000038', $fila);
    $url_encuesta = toba_http::get_protocolo().toba_http::get_nombre_servidor().toba::vinculador()->get_url(null, '3464', consultas_encuestas::agregar_estilo_preview_default(['encuesta' => $seleccion['encuesta']]));

    if (empty($seleccion)) {
        return;
    }

    $nombre_archivo = 'qr_codigo_'.uniqid();
    $builder_codigo_qr = new builder_codigo_qr($url_encuesta, $nombre_archivo);
    $builder_codigo_qr->generar_codigo_qr();
    $src = $builder_codigo_qr->get_recurso_imagen_temp();

    echo $builder_codigo_qr->get_tag_html_imagen($src, $nombre_archivo);
