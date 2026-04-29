<?php

declare(strict_types=1);

namespace Alexw\RedisCache\Tests;

use Psr\SimpleCache\CacheInterface;

/**
 * In-memory PSR-16 implementation for tests.
 */
final class ArrayCache implements CacheInterface
{
    private array $store = [];
    private array $expiry = [];

    public function get(string $key, mixed $default = null): mixed
    {
        if (!$this->has($key)) {
            return $default;
        }
        return $this->store[$key];
    }

    public function set(string $key, mixed $value, \DateInterval|int|null $ttl = null): bool
    {
        $this->store[$key] = $value;
        if (is_int($ttl) && $ttl > 0) {
            $this->expiry[$key] = time() + $ttl;
        } else {
            unset($this->expiry[$key]);
        }
        return true;
    }

    public function delete(string $key): bool
    {
        unset($this->store[$key], $this->expiry[$key]);
        return true;
    }

    public function clear(): bool
    {
        $this->store = [];
        $this->expiry = [];
        return true;
    }

    public function getMultiple(iterable $keys, mixed $default = null): iterable
    {
        $result = [];
        foreach ($keys as $key) {
            $result[$key] = $this->get($key, $default);
        }
        return $result;
    }

    public function setMultiple(iterable $values, \DateInterval|int|null $ttl = null): bool
    {
        foreach ($values as $key => $value) {
            $this->set((string)$key, $value, $ttl);
        }
        return true;
    }

    public function deleteMultiple(iterable $keys): bool
    {
        foreach ($keys as $key) {
            $this->delete($key);
        }
        return true;
    }

    public function has(string $key): bool
    {
        if (!array_key_exists($key, $this->store)) {
            return false;
        }
        if (isset($this->expiry[$key]) && $this->expiry[$key] < time()) {
            $this->delete($key);
            return false;
        }
        return true;
    }
}
