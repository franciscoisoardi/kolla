<?php
require __DIR__."/../../../../vendor/siu-toba/framework/proyectos/toba_usuarios/php/lib/rest_arai_usuarios.php";
require __DIR__."/../../../../vendor/siu-toba/framework/proyectos/toba_usuarios/php/lib/InterfaseApiUsuarios.php";
require __DIR__."/../../../../vendor/siu-toba/framework/proyectos/toba_usuarios/php/lib/api_usuarios_1.php";
require __DIR__."/../../../../vendor/siu-toba/framework/proyectos/toba_usuarios/php/lib/api_usuarios_2.php";

use GuzzleHttp\Psr7;
use GuzzleHttp\Exception\RequestException;

class ci_seleccion_usuario_arai extends toba_ci 
{
    protected $s__filtro;
    
    //-----------------------------------------------------------------------------------
	//---- cuadro -----------------------------------------------------------------------
	//-----------------------------------------------------------------------------------

    function conf__cuadro(toba_ei_cuadro $cuadro)
	{
        if (isset($this->s__filtro)) {
            $cuadro->set_datos($this->get_usuarios_disponibles_aplicacion());
        }
        
	}

    function get_usuarios_disponibles_aplicacion()
    {
        $datos = [];
        
        if (toba::instalacion()->vincula_arai_usuarios()) {
            try {
                $datos = rest_arai_usuarios::instancia()->get_usuarios($this->s__filtro, SIUToba\Framework\Arai\RegistryHooksProyectoToba::getAppUniqueId());
            } catch (RequestException $e) {
                $this->manejar_excepcion_request($e);
            } catch (Exception $e) {
                toba::logger()->error($e->getTrace());
                throw new toba_error('Ocurrió un error al contactar a la api de Arai Usuarios. Revise el log.');
            }
            
        }
        
        return $datos;
    }

	//-----------------------------------------------------------------------------------
	//---- filtro -----------------------------------------------------------------------
	//-----------------------------------------------------------------------------------

	function conf__filtro(toba_ei_filtro $filtro)
	{
        $filtro->columna('apellido')->set_condicion_fija('es_igual_a', true);
        $filtro->columna('identificador')->set_condicion_fija('es_igual_a', true);
        $filtro->columna('email')->set_condicion_fija('es_igual_a', true);
        
        if (isset($this->s__filtro)) {
            $filtro->set_datos($this->s__filtro);
        }
	}

	function evt__filtro__filtrar($datos)
	{
        $this->s__filtro = $datos;
	}

	function evt__filtro__cancelar()
	{
        unset($this->s__filtro);
	}
    
    private function manejar_excepcion_request(RequestException $e)
	{
		$msg = $e->getMessage() . PHP_EOL . Psr7\str($e->getRequest()) . PHP_EOL;
		if ($e->hasResponse()) {
			$msg .= Psr7\str($e->getResponse()) . PHP_EOL;
		}
        toba::logger()->error($msg);
		throw new toba_error('Error en el pedido a la api Arai Usuarios. Revise el log.');
	}

}
?>