<?php

namespace SIU\Kolla\Cache;

use Psr\SimpleCache\CacheInterface;
use Psr\SimpleCache\InvalidArgumentException;

class ApcuCache implements CacheInterface
{
    private int $defaultTtl;

    public function __construct(int $defaultTtl = 3600)
    {
        $this->defaultTtl = $defaultTtl;

        if (!$this->isAvailable()) {
            throw new \RuntimeException("APCu no está habilitado.");
        }
    }

    public function get($key, $default = null): mixed
    {
        $this->validateKey($key);
        $value = apcu_fetch($key, $success);
        return $success ? $value : $default;
    }

    public function set($key, $value, $ttl = null): bool
    {
        $this->validateKey($key);
        $ttl = $ttl ?? $this->defaultTtl;
        return apcu_store($key, $value, (int)$ttl);
    }

    public function delete($key): bool
    {
        $this->validateKey($key);
        return (bool) apcu_delete($key);
    }

    public function clear(): bool
    {
        return apcu_clear_cache();
    }

    public function getMultiple($keys, $default = null): iterable
    {
        if (!is_iterable($keys)) {
            throw new InvalidArgumentException("Keys debe ser iterable");
        }

        $result = [];
        $values = apcu_fetch((array) $keys, $success);
        foreach ($keys as $key) {
            $this->validateKey($key);
            $result[$key] = $success && isset($values[$key]) ? $values[$key] : $default;
        }
        return $result;
    }

    public function setMultiple($values, $ttl = null): bool
    {
        if (!is_iterable($values)) {
            throw new InvalidArgumentException("Values debe ser iterable");
        }

        $ttl = $ttl ?? $this->defaultTtl;
        $errors = apcu_store((array) $values, null, (int)$ttl);
        return empty($errors);
    }

    public function deleteMultiple($keys): bool
    {
        if (!is_iterable($keys)) {
            throw new InvalidArgumentException("Keys debe ser iterable");
        }

        $ok = true;
        foreach ($keys as $key) {
            $this->validateKey($key);
            $ok = $ok && (bool) apcu_delete($key);
        }
        return $ok;
    }

    public function has($key): bool
    {
        $this->validateKey($key);
        apcu_fetch($key, $success);
        return $success;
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
        return extension_loaded('apcu') && ini_get('apc.enabled');
    }
}
