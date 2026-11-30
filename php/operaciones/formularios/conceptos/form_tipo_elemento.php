<?php
class form_tipo_elemento extends toba_ei_formulario
{
    //-----------------------------------------------------------------------------------
    //---- JAVASCRIPT -------------------------------------------------------------------
    //-----------------------------------------------------------------------------------

    function extender_objeto_js()
    {
        $mensaje_obligatoriedad = 'La <b>Descripción</b> del tipo de elemento es obligatoria.';
        
        echo "
        
        //---- Validacion general ----------------------------------

        {$this->objeto_js}.evt__validar_datos = function()
        {
            if (!this.ef('descripcion').tiene_estado()) {
                notificacion.agregar('$mensaje_obligatoriedad');
                return false;
            }
            
            return true;
        }
        ";
    }

}
?>