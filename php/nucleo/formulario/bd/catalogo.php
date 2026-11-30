<?php

use SIU\Kolla\Cache\CacheFactory;

class catalogo
{
	//----------------------------------------------------
	// Acceso al CATALOGO
	//----------------------------------------------------

	/**
	 * Se encarga de consultar un método de una clase.
	 * Decide si se utiliza o no cache.
	 * 
	 * @param string $clase Nombre de la clase
	 * @param string $metodo Método de la clase
	 * @param array $parametros Parámetros del método
	 * @param bool $utilizar_cache Se puede forzar el no uso de cache
     * 
	 * @return array
	 */
	static function consultar($clase, $metodo, $parametros = [], $utilizar_cache = true)
	{
		$metadata = static::get_metadata_catalogo($clase, $metodo);

		// @todo validar parámetros ($metadata obtenida del catálogo)

        if ($utilizar_cache) {
            $cache = CacheFactory::instancia();
        } else {
            $cache = false;
        }

		if ($cache) {
			$clave = self::generar_clave_cache($clase, $metodo, $parametros);

			toba::logger()->info("[CATALOGO] Consulta | {$clase}::{$metodo} | clave={$clave}");

			if ($parametros) {
				toba::logger()->debug("[CATALOGO] Parámetros");
				toba::logger()->var_dump($parametros);
			}

			$dato = $cache->get($clave);

			if ($dato === null) {
				toba::logger()->notice("[CATALOGO] Cache MISS | {$clase}::{$metodo} | clave={$clave}");

				$dato = call_user_func_array([$clase, $metodo], $parametros);
				$cache->set($clave, $dato);

				toba::logger()->debug("[CATALOGO] Resultado almacenado en cache | clave={$clave}");
			} else {
				toba::logger()->info("[CATALOGO] Cache HIT | {$clase}::{$metodo} | clave={$clave}");
			}
		} else {
			toba::logger()->info("[CATALOGO] Consulta SIN cache | {$clase}::{$metodo}");
			
			if ($parametros) {
				toba::logger()->debug("[CATALOGO] Parámetros");
				toba::logger()->var_dump($parametros);
			}

			$dato = call_user_func_array([$clase, $metodo], $parametros);
		}

		return $dato;
	}

	static function get_metadata_catalogo($clase, $metodo)
	{
		$metodo_metadata = $clase.'__'.$metodo;

		$info_catalogo = __DIR__.'/info_catalogo';

		if (!method_exists('info_catalogo', $metodo_metadata)) {
			throw new toba_error("CATALOGO: el método '{$metodo}' no existe en la clase '{$clase}'");
		}

		return call_user_func(['info_catalogo', $metodo_metadata]);
	}

	private static function generar_clave_cache(string $clase, string $metodo, array $parametros = []): string
	{
		$namespace = 'catalogo';

		// Normalizar parámetros
		$paramString = $parametros
			? json_encode($parametros, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
			: '';

		// Hash corto para evitar claves demasiado largas
		$hash = $paramString ? substr(md5($paramString), 0, 16) : 'noargs';

		return sprintf('%s:%s:%s:%s', $namespace, $clase, $metodo, $hash);
	}

}

?>
