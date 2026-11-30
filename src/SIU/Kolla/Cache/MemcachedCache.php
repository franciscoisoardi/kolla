<?php

namespace SIU\Kolla\Cache;

use Psr\SimpleCache\CacheInterface;
use Psr\SimpleCache\InvalidArgumentException;

class MemcachedCache implements CacheInterface
{
    private \Memcached $client;
    private int $defaultTtl;

    public function __construct(array $servers = [['127.0.0.1', 11211]], int $defaultTtl = 3600)
    {
        $this->defaultTtl = $defaultTtl;

        if (!$this->isAvailable()) {
            throw new \RuntimeException("La extension Memcached no esta disponible.");
        }

        $this->client = new \Memcached();
        if (empty($this->client->getServerList())) {
            $this->client->addServers($servers);
        }
    }

    public function get($key, $default = null): mixed
    {
        $this->validateKey($key);
        $value = $this->client->get($key);
        return $this->client->getResultCode() === \Memcached::RES_SUCCESS ? $value : $default;
    }

    public function set($key, $value, $ttl = null): bool
    {
        $this->validateKey($key);
        $ttl = $ttl ?? $this->defaultTtl;
        return $this->client->set($key, $value, (int)$ttl);
    }

    public function delete($key): bool
    {
        $this->validateKey($key);
        return $this->client->delete($key) || $this->client->getResultCode() === \Memcached::RES_NOTFOUND;
    }

    public function clear(): bool
    {
        return $this->client->flush();
    }

    public function getMultiple($keys, $default = null): iterable
    {
        if (!is_iterable($keys)) {
            throw new InvalidArgumentException("Keys debe ser iterable");
        }

        $keys = (array)$keys;
        $values = $this->client->getMulti($keys);
        $result = [];

        foreach ($keys as $key) {
            $this->validateKey($key);
            $result[$key] = $values[$key] ?? $default;
        }

        return $result;
    }

    public function setMultiple($values, $ttl = null): bool
    {
        if (!is_iterable($values)) {
            throw new InvalidArgumentException("Values debe ser iterable");
        }

        $ttl = $ttl ?? $this->defaultTtl;
        return $this->client->setMulti((array)$values, (int)$ttl);
    }

    public function deleteMultiple($keys): bool
    {
        if (!is_iterable($keys)) {
            throw new InvalidArgumentException("Keys debe ser iterable");
        }

        $ok = true;
        foreach ($keys as $key) {
            $this->validateKey($key);
            $res = $this->client->delete($key);
            if (!$res && $this->client->getResultCode() !== \Memcached::RES_NOTFOUND) {
                $ok = false;
            }
        }
        return $ok;
    }

    public function has($key): bool
    {
        $this->validateKey($key);
        $this->client->get($key);
        return $this->client->getResultCode() === \Memcached::RES_SUCCESS;
    }

    // --- helpers internos ---

    private function validateKey(string $key): void
    {
        if (!is_string($key) || $key === '') {
            throw new InvalidArgumentException("La key no puede estar vacía y debe ser string");
        }
    }

    private function isAvailable(): bool
    {
        return extension_loaded('memcached');
    }
}
