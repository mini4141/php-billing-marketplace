<?php

namespace App\Controller;

use App\EventSubscriber\RequestMetricsSubscriber;
use App\Service\Database;
use App\Service\Redis;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** Prometheus text format: request counters from Redis and the booking count from MySQL. */
final class MetricsController
{
    public function __construct(private readonly Redis $redis, private readonly Database $db)
    {
    }

    #[Route('/metrics', name: 'metrics', methods: ['GET'])]
    public function __invoke(): Response
    {
        $lines = ['# HELP app_http_requests_total HTTP requests by route, method and status.', '# TYPE app_http_requests_total counter'];
        foreach ($this->redis->client()->hgetall(RequestMetricsSubscriber::HASH) as $key => $count) {
            [$route, $method, $status] = explode('|', $key);
            $lines[] = sprintf('app_http_requests_total{route="%s",method="%s",status="%s"} %d', $route, $method, $status, $count);
        }
        $bookings = (int) $this->db->connection()->fetchOne('SELECT COUNT(*) FROM booking');
        $lines[] = '# HELP app_bookings_total Bookings stored.';
        $lines[] = '# TYPE app_bookings_total gauge';
        $lines[] = "app_bookings_total $bookings";

        return new Response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; version=0.0.4']);
    }
}
