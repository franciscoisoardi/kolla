<?php

class form_dependencia extends toba_ei_formulario
{
    
    function extender_objeto_js()
	{
        echo "
        {$this->objeto_js}.evt__condicion__procesar = function(es_inicial)
		{
            if ( this.ef('valor_hasta') ) {
                var estado = this.ef('condicion').get_estado();
                if ( estado == 'entre' ) {
                    this.ef('valor_hasta').mostrar();
                } else {
                    this.ef('valor_hasta').ocultar(true);
                }
            }
        }
        ";
    }
}
