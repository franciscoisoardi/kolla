<?php
class ci_comprobantes_popup extends toba_ci
{
    protected $s__filtro;

    function get_where()
    {
        $unidad_gestion = toba::memoria()->get_dato('unidad_gestion_popup');

        $clausulas = $this->dep('filtro')->get_sql_clausulas();

        $clausulas['unidad_gestion'] = 'unidad_gestion = '.toba::db()->quote($unidad_gestion);

        return implode(' AND ', $clausulas);
    }
    
    //-----------------------------------------------------------------------------------
    //---- cuadro -----------------------------------------------------------------------
    //-----------------------------------------------------------------------------------

    function conf__cuadro(toba_ei_cuadro $cuadro)
    {
        $cuadro->set_datos(dao_encuestas::get_comprobantes($this->get_where()));
        $cuadro->desactivar_modo_clave_segura();
    }

	//-----------------------------------------------------------------------------------
	//---- filtro -----------------------------------------------------------------------
	//-----------------------------------------------------------------------------------

	function conf__filtro(toba_ei_filtro $filtro)
	{
        if (!isset($this->s__filtro)) {
            $this->s__filtro = [
                'destacado' => [
                    'condicion' => 'es_igual_a',
                    'valor' => true
                ]
            ];
        }
        
        $filtro->set_datos($this->s__filtro);
	}

	function evt__filtro__filtrar($datos)
	{
        $this->s__filtro = $datos;
	}

	function evt__filtro__cancelar()
	{
        unset($this->s__filtro);
	}

}
?>