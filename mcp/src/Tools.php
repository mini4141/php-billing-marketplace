<?php

namespace Mcp;

/** The two tools: search_bookings (through the marketplace API, with a Keycloak service-account token) and revenue_today (ClickHouse). */
final class Tools
{
    public function __construct(private readonly array $env)
    {
    }

    public static function definitions(): array
    {
        return [
            [
                'name' => 'search_bookings',
                'title' => 'Search bookings',
                'description' => 'Find recent marketplace bookings by guest name and/or city. Returns up to 20 bookings, newest first.',
                'inputSchema' => ['type' => 'object', 'properties' => [
                    'guest' => ['type' => 'string', 'description' => 'Part of the guest name'],
                    'city' => ['type' => 'string', 'description' => 'Exact city of the listing'],
                ]],
            ],
            [
                'name' => 'revenue_today',
                'title' => 'Revenue today',
                'description' => 'Paid revenue for today (UTC) from the ClickHouse payments table.',
                'inputSchema' => ['type' => 'object', 'properties' => new \stdClass()],
            ],
        ];
    }

    public function call(string $name, array $args): array
    {
        return match ($name) {
            'search_bookings' => $this->searchBookings($args),
            'revenue_today' => $this->revenueToday(),
            default => throw new \InvalidArgumentException("unknown tool $name"),
        };
    }

    private function searchBookings(array $args): array
    {
        $token = $this->http('POST', $this->env['KEYCLOAK_INTERNAL_URL'] . '/protocol/openid-connect/token', http_build_query([
            'grant_type' => 'client_credentials',
            'client_id' => $this->env['MCP_CLIENT_ID'],
            'client_secret' => $this->env['MCP_CLIENT_SECRET'],
        ]), ['Content-Type: application/x-www-form-urlencoded'])['access_token'];
        $query = http_build_query(array_filter(['guest' => $args['guest'] ?? null, 'city' => $args['city'] ?? null]));

        return $this->http('GET', rtrim($this->env['MARKETPLACE_URL'], '/') . '/bookings?' . $query, null, ['Authorization: Bearer ' . $token]);
    }

    private function revenueToday(): array
    {
        $sql = "SELECT toString(today()) AS day, count() AS payments, round(sum(amount) / 100, 2) AS revenue_eur FROM reporting.payments WHERE toDate(ts) = today() FORMAT JSONEachRow";
        $raw = $this->http('POST', $this->env['CLICKHOUSE_URL'] . '/', $sql, [
            'X-ClickHouse-User: ' . $this->env['CLICKHOUSE_USER'], 'X-ClickHouse-Key: ' . $this->env['CLICKHOUSE_PASSWORD'],
        ], false);

        return json_decode(trim($raw), true) + ['currency' => 'EUR'];
    }

    private function http(string $method, string $url, ?string $body, array $headers, bool $json = true): array|string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_HTTPHEADER => $headers]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($res === false || $code >= 300) {
            throw new \RuntimeException("$method $url answered HTTP $code");
        }

        return $json ? json_decode($res, true, 512, JSON_THROW_ON_ERROR) : $res;
    }
}
