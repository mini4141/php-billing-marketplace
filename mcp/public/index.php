<?php

require __DIR__ . '/../vendor/autoload.php';

use Mcp\Server;
use Mcp\Tools;

$log = static function (array $fields): void {
    file_put_contents('php://stderr', json_encode(['ts' => date(DATE_ATOM), 'service' => 'mcp'] + $fields) . "\n");
};
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
header('Content-Type: application/json');

if ($path === '/healthz') {
    echo json_encode(['status' => 'ok', 'service' => 'mcp']);

    return;
}
if ($path !== '/mcp' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code($path === '/mcp' ? 405 : 404);
    echo json_encode(['error' => 'POST /mcp only']);

    return;
}
$msg = json_decode(file_get_contents('php://input'), true);
if (!is_array($msg)) {
    http_response_code(400);
    echo json_encode(['jsonrpc' => '2.0', 'id' => null, 'error' => ['code' => -32700, 'message' => 'parse error']]);

    return;
}
$response = (new Server(new Tools(getenv())))->handle($msg);
$log(['level' => 'info', 'message' => 'mcp request', 'method' => $msg['method'] ?? null, 'tool' => $msg['params']['name'] ?? null]);
if (($msg['method'] ?? '') === 'initialize') {
    header('Mcp-Session-Id: ' . bin2hex(random_bytes(16)));
}
if ($response === null) {
    http_response_code(202);

    return;
}
echo json_encode($response, JSON_UNESCAPED_SLASHES);
