<?php

namespace SIU\Kolla\Instalador\Paso;

use SIU\Instalador\Toba\Paso\ParametrizarToba;
use Psr\Log\LogLevel;

class ParametrizarKolla extends ParametrizarToba
{
    protected function run()
    {
        parent::run();
        
        $this->cargarParametrosCache();
    }

    protected function cargarParametrosCache()
    {
        if (getenv('CACHE_DRIVER')) {
            $parametros = [
                'cache_driver' => $this->getEnv('CACHE_DRIVER', 'null'),
                'cache_ttl' => $this->getEnv('CACHE_TTL', 3600),
                'cache_memcached_hosts' => getenv('CACHE_MEMCACHED_HOSTS'),
                'cache_redis_host' => getenv('CACHE_REDIS_HOST'),
                'cache_redis_port' => getenv('CACHE_REDIS_PORT'),
            ];

            $this->getContexto()->set('parametros.cache', $parametros);
        }
    }
 
}