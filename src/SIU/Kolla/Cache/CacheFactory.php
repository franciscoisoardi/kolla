<?php

namespace SIU\Kolla\Cache;

use Psr\SimpleCache\CacheInterface;
use toba_ini;

class CacheFactory
{
    /** @var CacheInterface|null */
    private static ?CacheInterface $instancia = null;

    /**
     * @return CacheInterface
     */
    public static function instancia() : CacheInterface
    {
         // Si ya existe una instancia, devolvemos esa
        if (self::$instancia !== null) {
            return self::$instancia;
        }

        $ini = new \toba_ini(\toba::nucleo()->toba_instalacion_dir().'/cache.ini');
        $config = $ini->get_entradas();
        $driver = strtolower($config['config']['driver'] ?? 'null');
        $ttl = $config['config']['ttl'] ?? 3600;
        $options = $config[$driver] ?? [];

        switch ($driver) :
            case 'apcu':
                self::$instancia = new ApcuCache($ttl);
                break;
            case 'memcached':
                // Los servers vienen como strings "host:port" → los parseamos
                $servers = array_map(function($host) {
                    [$ip, $port] = explode(':', $host);
                    return [$ip, (int)$port];
                }, explode(',', $options['hosts']));

                self::$instancia = new MemcachedCache($servers, $ttl);
                break;
            case 'redis':
                $host = $options['host'] ?? '127.0.0.1';
                $port = $options['port'] ?? 6379;

                try {
                    $redis = new \Redis();
                    $redis->connect($host, $port);
                    self::$instancia = new RedisCache($redis, $ttl);
                } catch (\RedisException $e) {
                    // Manejo de excepción específica
                    \toba::logger()->error("[Redis Error] " . $e->getMessage() . PHP_EOL);

                    throw new \toba_error("Redis Error: error al conectarse al servidor.");
                } catch (\Exception $e) {
                    // Manejo de excepción general
                    \toba::logger()->error("[Cache Error] " . $e->getMessage() . PHP_EOL);

                    throw new \toba_error("Cache: error general.");
                }
                break;
            case 'null':
            default:
                self::$instancia = new NullCache();
        endswitch;

        \toba::logger()->debug('Administrador de cache: '.strtoupper($driver));

        return self::$instancia;
    }

}
