<?php


namespace SIU\Kolla\Instalador\Paso;

use SIU\Instalador\Toba\Paso\TobaConfiguracion;
use SIU\TobaIni\Ini;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;

class KollaConfiguracion extends TobaConfiguracion
{

    public function configurarCache($parametros)
    {
        $path_ini = $this->instalacion_dir.'/cache.ini';
        $cache_ini = new Ini($path_ini);
        $cache_ini->vaciar();

        $cache_config = [
            'config' => [
                'driver' => 'null',
                'ttl' => '3600'
            ]
        ];

        if (is_array($parametros)) {
            if (isset($parametros['cache_driver'])) {
                $cache_config['config']['driver'] = $parametros['cache_driver'];
            }

            if (isset($parametros['cache_ttl'])) {
                $cache_config['config']['ttl'] = $parametros['cache_ttl'];
            }

            switch ($cache_config['config']['driver']) :
                case 'apcu':
                    // No requiere configuración adicional
                    break;
                case 'memcached':
                    $cache_config['memcached'] = [];

                    if (isset($parametros['cache_memcached_hosts'])) {
                        $cache_config['memcached']['hosts'] = $parametros['cache_memcached_hosts'];
                    }
                    break;
                case 'redis':
                    $cache_config['redis'] = [];

                    if (isset($parametros['cache_redis_host'])) {
                        $cache_config['redis']['host'] = $parametros['cache_redis_host'];
                    }

                    if (isset($parametros['resthooks_redis_host'])) {
                        $cache_config['redis']['port'] = $parametros['cache_redis_port'];
                    }
                    break;
                case 'null':
                    break;
            endswitch;

            $cache_ini->set_entradas($cache_config);
        }

        $this->paso->msgNoteLog("Se creo la configuración de cache", "[ CACHE ] Se creo la configuración de cache con los siguientes valores: ".var_export($cache_ini->get_entradas(), true));

        $cache_ini->guardar();
    }
}
