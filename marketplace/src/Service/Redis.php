<?php

namespace App\Service;

use Predis\Client;

/** Shared Redis client: availability cache, request counters and the recent error list. */
final class Redis
{
    private ?Client $client = null;

    public function __construct(private readonly string $redisUrl)
    {
    }

    public function client(): Client
    {
        return $this->client ??= new Client($this->redisUrl, ['read_write_timeout' => 2]);
    }
}
