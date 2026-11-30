<?php

use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;

class builder_codigo_qr
{
    protected $url;
    protected $nombre_archivo;

    public function __construct($url, $nombre_archivo)
    {
        $this->url = $url;
        $this->nombre_archivo = $nombre_archivo;
    }
    
    public function generar_codigo_qr()
    {
        $renderer = new GDLibRenderer(400);
        $writer = new Writer($renderer);
        $path_file = toba_proyecto::get_path()."/www/temp/".$this->nombre_archivo;
        $writer->writeFile($this->url, $path_file);
    }
    
    public function get_recurso_imagen_temp()
    {
        $version = toba::memoria()->get_dato_instancia('proyecto_revision_recursos_cliente');
        $agregado_url = (!is_null($version) && trim($this->nombre_archivo) != '') ? "?av=$version": '';
        
        return toba_recurso::url_proyecto('kolla')."/temp/".$this->nombre_archivo.$agregado_url;
    }
    
    public function get_tag_html_imagen($src, $nombre_archivo)
    {
        return "
            <img src = '$src'>
            <br><br>
            <div class = 'col text-center'>
                <a href = '$src'
                   download = '$nombre_archivo'
                   class = 'btn btn-primary'
                   role = 'button'>Descargar QR
                </a>
            </div>
            <br>
            ";
    }
    
}
?>