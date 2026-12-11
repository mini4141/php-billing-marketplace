<?php

namespace App\Service;

use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Sentry-style error tracking without a Sentry account: every unhandled exception becomes an event
 * (id, level, exception, top frames, request, tags), logged as JSON and kept in a Redis list for /errors.
 */
final class ErrorReporter
{
    public const LIST = 'errors:recent';

    public function __construct(private readonly Redis $redis, private readonly LoggerInterface $sentryLogger)
    {
    }

    public function capture(\Throwable $e, Request $request): array
    {
        $event = [
            'event_id' => bin2hex(random_bytes(16)),
            'timestamp' => (new \DateTimeImmutable())->format(DATE_ATOM),
            'level' => 'error',
            'platform' => 'php',
            'release' => getenv('APP_RELEASE') ?: 'dev',
            'tags' => ['service' => 'marketplace-api'],
            'exception' => [
                'type' => $e::class,
                'value' => $e->getMessage(),
                'stacktrace' => array_map(
                    fn (array $f) => ['function' => ($f['class'] ?? '').($f['type'] ?? '').$f['function'], 'file' => basename($f['file'] ?? '?'), 'line' => $f['line'] ?? 0],
                    array_slice($e->getTrace(), 0, 5),
                ),
            ],
            'request' => ['method' => $request->getMethod(), 'url' => $request->getPathInfo()],
        ];
        $this->sentryLogger->error('unhandled exception', $event);
        try {
            $this->redis->client()->lpush(self::LIST, [json_encode($event)]);
            $this->redis->client()->ltrim(self::LIST, 0, 49);
        } catch (\Throwable) {
            // error tracking must never hide the original error
        }

        return $event;
    }

    /** @return list<array> */
    public function recent(int $n = 10): array
    {
        return array_map(fn ($j) => json_decode($j, true), $this->redis->client()->lrange(self::LIST, 0, $n - 1));
    }
}
