<?php

declare(strict_types=1);

namespace Alexw\RedisCache;

use Psr\SimpleCache\CacheInterface;

/**
 * Tag-based cache invalidation on top of any PSR-16 cache.
 *
 * Strategy: version-based keys.
 *   - Each tag has a version number stored in cache.
 *   - The real cache key includes current tag versions.
 *   - Invalidating a tag increments its version → old keys become unreachable.
 *   - Old data expires naturally by TTL — no cleanup needed.
 *
 * Key layout:
 *   data:   "d:{key}|{tag1}={v1},{tag2}={v2}"
 *   tag version: "tv:{tag}"
 */
final class TaggedCache
{
    private const DATA_PREFIX    = 'd:';
    private const VERSION_PREFIX = 'tv:';

    public function __construct(
        private readonly CacheInterface $cache,
        private readonly int $defaultTtl = 3600,
    ) {}

    public function get(string $key, array $tags = [], mixed $default = null): mixed
    {
        return $this->cache->get($this->versionedKey($key, $tags), $default);
    }

    public function set(string $key, mixed $value, ?int $ttl = null, array $tags = []): bool
    {
        return $this->cache->set(
            $this->versionedKey($key, $tags),
            $value,
            $ttl ?? $this->defaultTtl,
        );
    }

    public function has(string $key, array $tags = []): bool
    {
        return $this->cache->has($this->versionedKey($key, $tags));
    }

    /**
     * Invalidate all entries that were stored with this tag.
     * O(1) — increments a single version counter.
     */
    public function clearByTag(string $tag): void
    {
        $versionKey     = self::VERSION_PREFIX . $tag;
        $currentVersion = (int)$this->cache->get($versionKey, 0);
        $this->cache->set($versionKey, $currentVersion + 1);
    }

    // --- Internal ---

    private function versionedKey(string $key, array $tags): string
    {
        if (empty($tags)) {
            return self::DATA_PREFIX . $key;
        }

        sort($tags);

        $versionParts = [];
        foreach ($tags as $tag) {
            $versionParts[] = $tag . '=' . $this->getTagVersion($tag);
        }

        return self::DATA_PREFIX . $key . '|' . implode(',', $versionParts);
    }

    private function getTagVersion(string $tag): int
    {
        return (int)$this->cache->get(self::VERSION_PREFIX . $tag, 0);
    }
}
