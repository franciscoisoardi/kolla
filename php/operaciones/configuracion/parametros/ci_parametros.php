<?php
class ci_parametros extends toba_ci
{
    protected $s__form;
    
	//-----------------------------------------------------------------------------------
	//---- Eventos ----------------------------------------------------------------------
	//-----------------------------------------------------------------------------------

	function evt__procesar()
	{
        parametros::set_parametro('JWT', 'kolla_jwt_key_simetrica', $this->s__form['kolla_jwt_key_simetrica']);
        
        toba::notificacion()->info('Parámetros actualizados');
	}

	function evt__cancelar()
	{
        unset($this->s__form);
	}

	//-----------------------------------------------------------------------------------
	//---- form_parametros --------------------------------------------------------------
	//-----------------------------------------------------------------------------------

	function conf__form_parametros(toba_ei_formulario $form)
	{
        if (isset($this->s__form)) {
            $form->set_datos($this->s__form);
            unset($this->s__form);
        } else {
            $datos = parametros::get_parametro('JWT', 'kolla_jwt_key_simetrica');
            
            if ($datos) {
                $form->set_datos(['kolla_jwt_key_simetrica' => $datos['valor']]);
            }
        }
	}

	function evt__form_parametros__modificacion($datos)
	{
        $this->s__form = $datos;
	}

}

?>