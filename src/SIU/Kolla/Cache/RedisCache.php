<?php

namespace SIU\Kolla\Cache;

use Psr\SimpleCache\CacheInterface;
use Psr\SimpleCache\InvalidArgumentException;

class RedisCache implements CacheInterface
{
    private \Redis $client;
    private int $defaultTtl;

    public function __construct(\Redis $client, int $defaultTtl = 3600)
    {
        $this->client = $client;
        $this->defaultTtl = $defaultTtl;
    }

    public function get($key, $default = null): mixed
    {
        $this->validateKey($key);
        $value = $this->client->get($key);
        return $value !== false ? unserialize($value) : $default;
    }

    public function set($key, $value, $ttl = null): bool
    {
        $this->validateKey($key);
        $ttl = $ttl ?? $this->defaultTtl;
        $data = serialize($value);

        return $ttl > 0
            ? $this->client->setex($key, $ttl, $data)
            : $this->client->set($key, $data);
    }

    public function delete($key): bool
    {
        $this->validateKey($key);
        return (bool)$this->client->del($key);
    }

    public function clear(): bool
    {
        return $this->client->flushDB();
    }

    public function getMultiple($keys, $default = null): iterable
    {
        if (!is_iterable($keys)) {
            throw new InvalidArgumentException("Keys debe ser iterable");
        }

        $result = [];
        $values = $this->client->mGet((array)$keys);

        foreach ((array)$keys as $i => $key) {
            $this->validateKey($key);
            $result[$key] = $values[$i] !== false ? unserialize($values[$i]) : $default;
        }
        return $result;
    }

    public function setMultiple($values, $ttl = null): bool
    {
        if (!is_iterable($values)) {
            throw new InvalidArgumentException("Values debe ser iterable");
        }

        $ttl = $ttl ?? $this->defaultTtl;
        $pipe = $this->client->multi(\Redis::PIPELINE);

        foreach ($values as $key => $value) {
            $this->validateKey($key);
            $data = serialize($value);
            if ($ttl > 0) {
                $pipe->setex($key, $ttl, $data);
            } else {
                $pipe->set($key, $data);
            }
        }

        $results = $pipe->exec();
        return !in_array(false, $results, true);
    }

    public function deleteMultiple($keys): bool
    {
        if (!is_iterable($keys)) {
            throw new InvalidArgumentException("Keys debe ser iterable");
        }
        return (bool)$this->client->del((array)$keys);
    }

    public function has($key): bool
    {
        $this->validateKey($key);
        return $this->client->exists($key) > 0;
    }

    private function validateKey(string $key): void
    {
        if (!is_string($key) || $key === '') {
            throw new InvalidArgumentException("La key no puede estar vacía y debe ser string");
        }
    }
}
