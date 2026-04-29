<?php

declare(strict_types=1);

namespace Alexw\RedisCache;

use Predis\Client;

final class RedisConnection
{
    private ?Client $client = null;

    public function __construct(
        private readonly Config $config,
    ) {}

    public function client(): Client
    {
        if ($this->client === null) {
            $this->client = new Client(
                [
                    'scheme'   => 'tcp',
                    'host'     => $this->config->host,
                    'port'     => $this->config->port,
                    'database' => $this->config->db,
                    'password' => $this->config->password,
                    'timeout'  => $this->config->timeout,
                ],
                [
                    'prefix' => $this->config->prefix,
                ]
            );
        }

        return $this->client;
    }
}
