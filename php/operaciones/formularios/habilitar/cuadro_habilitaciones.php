<?php

class cuadro_habilitaciones extends toba_ei_cuadro
{
    function inicializar($parametros=array())
	{
		parent::inicializar($parametros);
        
        $this->evento('destacar')->set_alineacion_pre_columnas(true);
	}
}