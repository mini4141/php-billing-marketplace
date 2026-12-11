<?php

namespace Mcp;

/**
 * Model Context Protocol over Streamable HTTP, JSON responses only (no SSE): one JSON-RPC 2.0 message per POST /mcp.
 * Implements initialize, notifications/initialized, ping, tools/list and tools/call.
 */
final class Server
{
    public const PROTOCOL_VERSION = '2025-06-18';

    public function __construct(private readonly Tools $tools)
    {
    }

    /** @return array|null the JSON-RPC response, or null for a notification (HTTP 202) */
    public function handle(array $msg): ?array
    {
        $id = $msg['id'] ?? null;
        $method = $msg['method'] ?? '';
        if ($id === null) {
            return null;
        }
        try {
            $result = match ($method) {
                'initialize' => [
                    'protocolVersion' => self::PROTOCOL_VERSION,
                    'capabilities' => ['tools' => ['listChanged' => false]],
                    'serverInfo' => ['name' => 'billing-marketplace-mcp', 'version' => '0.1.0'],
                    'instructions' => 'Tools for the rental marketplace: search bookings and read today\'s paid revenue.',
                ],
                'ping' => new \stdClass(),
                'tools/list' => ['tools' => Tools::definitions()],
                'tools/call' => $this->call($msg['params'] ?? []),
                default => throw new \BadMethodCallException("method not found: $method"),
            };
        } catch (\BadMethodCallException $e) {
            return ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => -32601, 'message' => $e->getMessage()]];
        }

        return ['jsonrpc' => '2.0', 'id' => $id, 'result' => $result];
    }

    private function call(array $params): array
    {
        try {
            $data = $this->tools->call((string) ($params['name'] ?? ''), (array) ($params['arguments'] ?? []));
        } catch (\Throwable $e) {
            // tool failures are results the model can read, not protocol errors
            return ['content' => [['type' => 'text', 'text' => 'error: ' . $e->getMessage()]], 'isError' => true];
        }

        return [
            'content' => [['type' => 'text', 'text' => json_encode($data, JSON_UNESCAPED_SLASHES)]],
            'structuredContent' => $data,
            'isError' => false,
        ];
    }
}
