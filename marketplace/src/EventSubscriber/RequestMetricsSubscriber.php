<?php

namespace App\EventSubscriber;

use App\Service\Redis;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/** Counts requests per route and status in Redis (PHP-FPM workers share nothing), read back by /metrics. */
final class RequestMetricsSubscriber implements EventSubscriberInterface
{
    public const HASH = 'metrics:http';

    public function __construct(private readonly Redis $redis)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::RESPONSE => ['onResponse', -100]];
    }

    public function onResponse(ResponseEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || in_array($request->getPathInfo(), ['/metrics', '/healthz'], true)) {
            return;
        }
        $route = $request->attributes->get('_route') ?? 'unmatched';
        try {
            $this->redis->client()->hincrby(self::HASH, sprintf('%s|%s|%d', $route, $request->getMethod(), $event->getResponse()->getStatusCode()), 1);
        } catch (\Throwable) {
            // metrics are best effort
        }
    }
}
