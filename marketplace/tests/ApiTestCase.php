<?php

namespace App\Tests;

use App\Kernel;
use App\Service\Database;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/** Boots the kernel once per test and sends requests with a token that FakeTokenVerifier accepts as admin. */
abstract class ApiTestCase extends TestCase
{
    private ?Kernel $kernel = null;

    protected function setUp(): void
    {
        $this->kernel = new Kernel('test', false);
        $this->kernel->boot();
        (new \App\Command\DbInitCommand($this->container()->get(Database::class)))
            ->run(new \Symfony\Component\Console\Input\ArrayInput(['--seed' => true]), new \Symfony\Component\Console\Output\NullOutput());
    }

    protected function tearDown(): void
    {
        $this->kernel?->shutdown();
        restore_exception_handler();
    }

    protected function container(): ContainerInterface
    {
        return $this->kernel->getContainer()->get('test.service_container');
    }

    protected function db(): Connection
    {
        return $this->container()->get(Database::class)->connection();
    }

    protected function request(string $method, string $uri, ?array $json = null): Response
    {
        $request = Request::create($uri, $method, [], [], [], ['CONTENT_TYPE' => 'application/json'], null === $json ? null : json_encode($json));
        $request->headers->set('Authorization', 'Bearer test');

        return $this->kernel->handle($request);
    }
}
