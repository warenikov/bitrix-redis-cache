<?php

declare(strict_types=1);

namespace Alexw\RedisCache;

use Psr\SimpleCache\CacheInterface;

final class RedisCache implements CacheInterface
{
    public function __construct(
        private readonly RedisConnection $connection,
        private readonly int $defaultTtl = 3600,
    ) {}

    public function get(string $key, mixed $default = null): mixed
    {
        $raw = $this->connection->client()->get($key);

        if ($raw === null) {
            return $default;
        }

        return unserialize($raw);
    }

    public function set(string $key, mixed $value, \DateInterval|int|null $ttl = null): bool
    {
        $seconds = $this->ttlToSeconds($ttl);
        $raw     = serialize($value);

        if ($seconds > 0) {
            $this->connection->client()->setex($key, $seconds, $raw);
        } else {
            $this->connection->client()->set($key, $raw);
        }

        return true;
    }

    public function delete(string $key): bool
    {
        $this->connection->client()->del([$key]);
        return true;
    }

    public function clear(): bool
    {
        $this->connection->client()->flushdb();
        return true;
    }

    public function getMultiple(iterable $keys, mixed $default = null): iterable
    {
        $keys   = $this->iterableToArray($keys);
        $raws   = $this->connection->client()->mget($keys);
        $result = [];

        foreach ($keys as $i => $key) {
            $raw = $raws[$i] ?? null;
            $result[$key] = $raw !== null ? unserialize($raw) : $default;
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
        $keys = $this->iterableToArray($keys);
        if (!empty($keys)) {
            $this->connection->client()->del($keys);
        }
        return true;
    }

    public function has(string $key): bool
    {
        return (bool)$this->connection->client()->exists($key);
    }

    public function connection(): RedisConnection
    {
        return $this->connection;
    }

    private function ttlToSeconds(\DateInterval|int|null $ttl): int
    {
        if ($ttl === null) {
            return $this->defaultTtl;
        }
        if ($ttl instanceof \DateInterval) {
            return (int)(new \DateTimeImmutable())->add($ttl)->getTimestamp()
                - (int)(new \DateTimeImmutable())->getTimestamp();
        }
        return $ttl;
    }

    private function iterableToArray(iterable $iterable): array
    {
        return $iterable instanceof \Traversable
            ? iterator_to_array($iterable, false)
            : array_values($iterable);
    }
}
