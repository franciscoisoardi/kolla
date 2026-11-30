<?php
/**
 * Clase singleton para gestionar las etiquetas.
 * La responsabilidad de esta clase es:
 * - Consultar si se trata de un componente etiqueta.
 * - Llamar al método que obtiene el correspondiente HTML mediante el builder.
*/

abstract class TipoEtiqueta
{
    const LABEL = "label"; // Por cuestiones de "legacy compat"...
    const TITULO = "etiqueta_titulo";
    const SUBTITULO = "label"; //"etiqueta_subtitulo";
    const TEXTO_ENRIQUECIDO = "etiqueta_texto_enriquecido";
}

class repositorio_etiquetas
{
    /**
     * Call this method to get singleton
     */
    public static function instance()
    {
        static $instance = false;
        
        if ($instance === false) {
            // Late static binding (PHP 5.3+)
            $instance = new static();
        }

        return $instance;
    }

    /**
     * Make constructor private, so nobody can call "new Class".
     */
    private function __construct() {}

    /**
     * Make clone magic method private, so nobody can clone instance.
     */
    private function __clone() {}

    /**
     * Make sleep magic method private, so nobody can serialize instance.
     */
    public function __sleep() {}

    /**
     * Make wakeup magic method private, so nobody can unserialize instance.
     */
    public function __wakeup() {}

    public function es_etiqueta($tipo)
    {
        if (in_array($tipo, [TipoEtiqueta::TITULO, TipoEtiqueta::SUBTITULO, TipoEtiqueta::TEXTO_ENRIQUECIDO, TipoEtiqueta::LABEL])) {
            return true;
        } else {
            return false;
        }
    }

    public function crear_salida(vista_builder $builder, $tipo, $id, $texto)
    {
        switch ($tipo) :
            case TipoEtiqueta::TITULO:
                $builder->crear_componente_titulo($id, $texto);
                break;
            case TipoEtiqueta::SUBTITULO:
                $builder->crear_componente_subtitulo($id, $texto);
                break;
            case TipoEtiqueta::TEXTO_ENRIQUECIDO:
                $builder->crear_componente_texto_enriquecido($id, $texto);
                break;
            case TipoEtiqueta::LABEL:
                $builder->crear_componente_label($id, $texto);
                break;
        endswitch;
    }
}