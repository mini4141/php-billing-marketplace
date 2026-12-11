<?php

namespace Mcp\Tests;

use Mcp\Server;
use Mcp\Tools;
use PHPUnit\Framework\TestCase;

final class ServerTest extends TestCase
{
    public function testInitializeAndToolsList(): void
    {
        $server = new Server(new Tools([]));

        $init = $server->handle(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize', 'params' => []]);
        $list = $server->handle(['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/list']);

        self::assertSame(Server::PROTOCOL_VERSION, $init['result']['protocolVersion']);
        self::assertSame(['search_bookings', 'revenue_today'], array_column($list['result']['tools'], 'name'));
        self::assertNull($server->handle(['jsonrpc' => '2.0', 'method' => 'notifications/initialized']));
    }
}
