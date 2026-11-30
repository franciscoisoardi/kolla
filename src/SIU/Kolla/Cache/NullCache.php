<?php

namespace SIU\Kolla\Cache;

use Psr\SimpleCache\CacheInterface;
use Psr\SimpleCache\InvalidArgumentException;

class NullCache implements CacheInterface
{
    public function get($key, $default = null): mixed
    {
        $this->validateKey($key);
        return $default;
    }

    public function set($key, $value, $ttl = null): bool
    {
        $this->validateKey($key);
        return true;
    }

    public function delete($key): bool
    {
        $this->validateKey($key);
        return true;
    }

    public function clear(): bool
    {
        return true;
    }

    public function getMultiple($keys, $default = null): iterable
    {
        if (!is_iterable($keys)) {
            throw new InvalidArgumentException("Keys debe ser iterable");
        }

        $result = [];
        foreach ($keys as $key) {
            $this->validateKey($key);
            $result[$key] = $default;
        }
        return $result;
    }

    public function setMultiple($values, $ttl = null): bool
    {
        if (!is_iterable($values)) {
            throw new InvalidArgumentException("Values debe ser iterable");
        }
        return true;
    }

    public function deleteMultiple($keys): bool
    {
        if (!is_iterable($keys)) {
            throw new InvalidArgumentException("Keys debe ser iterable");
        }
        return true;
    }

    public function has($key): bool
    {
        $this->validateKey($key);
        return false;
    }

    private function validateKey(string $key): void
    {
        if (!is_string($key) || $key === '') {
            throw new InvalidArgumentException("La key no puede estar vacía y debe ser string");
        }
    }
}
