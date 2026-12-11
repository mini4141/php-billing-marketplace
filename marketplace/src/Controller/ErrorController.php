<?php

namespace App\Controller;

use App\Service\ErrorReporter;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/** Error tracking view (admin only) and a deliberate failure to prove the pipeline. */
final class ErrorController
{
    public function __construct(private readonly ErrorReporter $reporter)
    {
    }

    #[Route('/errors', name: 'errors', methods: ['GET'])]
    public function recent(): JsonResponse
    {
        return new JsonResponse(['items' => $this->reporter->recent()]);
    }

    #[Route('/debug/error', name: 'debug_error', methods: ['POST'])]
    public function fail(): never
    {
        throw new \RuntimeException('deliberate failure from /debug/error');
    }
}
