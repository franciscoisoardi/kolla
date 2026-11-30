<?php 

class ci_navegacion_por_ug_reportes extends ci_navegacion_por_ug
{
    /**
     * Retorna las habilitaciones para el combo de acuerdo a
     * la Unidad de Gestión seteada y si esta archivada o no
     */
    function get_habilitaciones($archivadas)
    {
        $this->set_ug();
        
        if ($archivadas == 2) { // Todas
            $archivadas = null;
        }
        
        return toba::consulta_php('consultas_habilitaciones')->get_habilitaciones_combo_por_ug_y_archivada($this->s__ug, $archivadas);
    }
    
}
?>