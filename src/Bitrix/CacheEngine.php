<?php

declare(strict_types=1);

namespace Alexw\RedisCache\Bitrix;

use Alexw\RedisCache\Config;
use Alexw\RedisCache\RedisCache;
use Alexw\RedisCache\RedisConnection;
use Bitrix\Main\Data\CacheEngineInterface;
use Bitrix\Main\Config\Configuration;

/**
 * Bitrix cache engine adapter backed by Redis.
 *
 * Configure in /bitrix/.settings.php:
 *
 *   'cache' => [
 *       'value' => [
 *           'type' => [
 *               'php'  => \Alexw\RedisCache\Bitrix\CacheEngine::class,
 *               'html' => \Alexw\RedisCache\Bitrix\CacheEngine::class,
 *           ],
 *           'redis' => [
 *               'host'        => '127.0.0.1',
 *               'port'        => 6379,
 *               'db'          => 0,
 *               'password'    => null,
 *               'prefix'      => 'bx:',
 *               'default_ttl' => 3600,
 *           ],
 *       ],
 *   ],
 */
final class CacheEngine implements CacheEngineInterface
{
    private static ?CacheEngine $instance = null;
    private RedisCache $cache;
    private string $keyPrefix;

    public function __construct(array $options = [])
    {
        $config      = Configuration::getValue('cache') ?? [];
        $redisConfig = $config['redis'] ?? [];

        $this->keyPrefix = $redisConfig['prefix'] ?? 'bx:';

        $cfg         = Config::fromArray($redisConfig);
        $connection  = new RedisConnection($cfg);
        $this->cache = new RedisCache($connection, $cfg->defaultTtl);

        self::$instance = $this;
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function isAvailable(): bool
    {
        try {
            // Predis connects lazily — ping forces the connection
            $this->cache->has('__ping__');
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Reads cached value into $vars. Returns true on cache hit.
     */
    public function read(&$vars, $baseDir, $initDir, $filename, $ttl): bool
    {
        $key   = $this->buildKey($baseDir, $initDir, $filename);
        $value = $this->cache->get($key);

        if ($value === null) {
            return false;
        }

        $vars = $value;
        return true;
    }

    /**
     * Writes $vars to cache with given TTL.
     */
    public function write($vars, $baseDir, $initDir, $filename, $ttl): void
    {
        $key = $this->buildKey($baseDir, $initDir, $filename);
        $this->cache->set($key, $vars, (int)$ttl);
    }

    /**
     * Removes a single cache entry or all entries under a directory.
     */
    public function clean($baseDir, $initDir = false, $filename = false): void
    {
        if ($filename !== false && $filename !== '') {
            // Single entry
            $this->cache->delete($this->buildKey($baseDir, $initDir ?: '', $filename));
            return;
        }

        // Directory — scan and delete all matching keys
        $pattern = $this->keyPrefix . ltrim($baseDir . ($initDir ?: ''), '/') . '*';
        $this->scanAndDelete($pattern);
    }

    /**
     * Always returns false — Redis manages TTL natively.
     */
    public function isCacheExpired($path): bool
    {
        return false;
    }

    // --- Internal ---

    private function buildKey(string $baseDir, string $initDir, string $filename): string
    {
        return ltrim($baseDir . $initDir, '/') . $filename;
    }

    private function scanAndDelete(string $pattern): void
    {
        $client = $this->cache->connection()->client();
        $cursor = 0;

        do {
            [$cursor, $keys] = $client->scan($cursor, ['MATCH' => $pattern, 'COUNT' => 100]);
            if (!empty($keys)) {
                $client->del($keys);
            }
        } while ($cursor !== '0' && $cursor !== 0);
    }
}
