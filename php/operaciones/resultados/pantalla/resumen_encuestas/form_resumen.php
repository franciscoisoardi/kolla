<?php

class form_resumen extends toba_ei_formulario
{
    //-----------------------------------------------------------------------------------
    //---- JAVASCRIPT -------------------------------------------------------------------
    //-----------------------------------------------------------------------------------

    function extender_objeto_js()
    {
        echo "
            
        //---- Procesamiento de EFs --------------------------------

        {$this->objeto_js}.evt__concepto__procesar = function(es_inicial)
        {
            if (!es_inicial) {
                this.set_evento(new evento_ei('recargar', false, false));
            }
        }
        ";
    }

}

?>