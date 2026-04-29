<?php

declare(strict_types=1);

namespace Alexw\RedisCache;

final class Config
{
    public function __construct(
        public readonly string  $host     = '127.0.0.1',
        public readonly int     $port     = 6379,
        public readonly int     $db       = 0,
        public readonly ?string $password = null,
        public readonly string  $prefix   = '',
        public readonly float   $timeout  = 2.0,
        public readonly int     $defaultTtl = 3600,
    ) {}

    public static function fromArray(array $params): self
    {
        return new self(
            host:       $params['host']        ?? '127.0.0.1',
            port:       (int)($params['port']  ?? 6379),
            db:         (int)($params['db']    ?? 0),
            password:   $params['password']    ?? null,
            prefix:     $params['prefix']      ?? '',
            timeout:    (float)($params['timeout'] ?? 2.0),
            defaultTtl: (int)($params['default_ttl'] ?? 3600),
        );
    }
}
