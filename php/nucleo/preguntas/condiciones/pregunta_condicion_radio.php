<?php

class pregunta_condicion_radio extends pregunta_condicion
{

    function get_js($campo, $valor)
    {
        $condiciones = json_encode(
            array_map('strval', explode(',', $valor))
        );

        $operador = $this->operador == '!' ? '!' : '';

        return "this.checked && valor != '' && {$operador}{$condiciones}.includes(String(valor))";
    }

}
