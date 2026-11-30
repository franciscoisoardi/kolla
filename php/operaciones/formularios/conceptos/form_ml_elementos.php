<?php

class form_ml_elementos extends toba_ei_formulario_ml
{
    /**
     * No permite que el usuario pueda ordenar las filas en el cliente
     */
    function desactivar_ordenamiento_filas()
    {
       $this->_info_formulario['filas_ordenar'] = false;
    }
    
    //-----------------------------------------------------------------------------------
    //---- JAVASCRIPT -------------------------------------------------------------------
    //-----------------------------------------------------------------------------------

    function extender_objeto_js()
    {
        $mensaje_repetidos = '¡Atención! Existen asociaciones [Elemento-Tipo] repetidas.';
        
        echo "
        
        //---- Validacion general ----------------------------------

        {$this->objeto_js}.evt__validar_datos = function()
        {
            var filas = this.filas()
            var estados = new Array();
            
            for (id_fila in filas) {
                var elemento = this.ef('elemento').ir_a_fila(filas[id_fila]).get_estado();
                var tipo_elemento = this.ef('tipo_elemento').ir_a_fila(filas[id_fila]).get_estado();
                var cant = estados.push(elemento + tipo_elemento);
            }

            for (i=0; i<cant; i++) {
                for (j=i+1; j<cant; j++) {
                    if (estados[i] == estados[j]){
                        alert('$mensaje_repetidos');
                        return false;
                    }				
                }
            }
            
            return true;		
        }
        ";
    }

}

?>