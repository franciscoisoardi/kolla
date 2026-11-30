<?php

    $fila = toba::memoria()->get_parametro('fila');
    $seleccion = toba_ei_cuadro::recuperar_clave_fila('2304', $fila);
    $habilitacion = toba::memoria()->get_dato('habilitacion');
    $datos_hab = dao_encuestas::get_datos_habilitacion($habilitacion);

    $parametros = [
        'fh' => $seleccion['formulario_habilitado'],
        'paginado' => $datos_hab['paginado'],
        'estilo' => $datos_hab['estilo'],
        'habilitacion' => $habilitacion,
        'texto_preliminar' => $datos_hab['texto_preliminar'] ? : ''
    ];

    $url_formulario_habilitado = toba_http::get_protocolo().toba_http::get_nombre_servidor().toba::vinculador()->get_url(null, '3464', $parametros);

    if (empty($seleccion)) {
        return;
    }

    $nombre_archivo = 'qr_codigo_'.uniqid();
    $builder_codigo_qr = new builder_codigo_qr($url_formulario_habilitado, $nombre_archivo);
    $builder_codigo_qr->generar_codigo_qr();
    $src = $builder_codigo_qr->get_recurso_imagen_temp();

    echo $builder_codigo_qr->get_tag_html_imagen($src, $nombre_archivo);
