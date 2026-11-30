<?php

class pregunta_condicion
{
    protected $etiqueta;
    protected $operador;
            
    function __construct($etiqueta, $operador=null)
	{
		$this->etiqueta = $etiqueta;
		$this->operador = $operador;
	}
    
    function get_etiqueta()
    {
        return $this->etiqueta;
    }
    
    function get_operador()
    {
        return $this->operador;
    }
    
    function get_js($campo, $valor)
    {
        $aux = ( $this->operador == '!=' ) ? "!": "";
        
        $to_array = explode(',', $valor);
        $to_array = json_encode(array_map('strval', $to_array));

        return "$campo != '' &&  {$aux}$to_array.includes($campo)";
    }

    function get_js_extra($extra=null)
    {
        $js_extra = ($extra != null) ? $extra." \n " : '';
        $js_extra .= " var valor = this.value;\n ";
        return $js_extra;
    }
    
}
