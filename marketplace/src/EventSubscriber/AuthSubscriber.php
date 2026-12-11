<?php

namespace App\EventSubscriber;

use App\Service\TokenVerifier;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/** Bearer-token check for the API. /healthz, /metrics and the /auth demo pages stay public; /errors and /debug need the admin role. */
final class AuthSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly TokenVerifier $verifier)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => ['onRequest', 10]];
    }

    public function onRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        $path = $request->getPathInfo();
        if (!$event->isMainRequest() || !preg_match('#^/(listings|bookings|errors|debug)#', $path)) {
            return;
        }
        $header = (string) $request->headers->get('Authorization');
        if (!str_starts_with($header, 'Bearer ')) {
            $event->setResponse(new JsonResponse(['error' => 'missing bearer token'], 401));

            return;
        }
        try {
            $claims = $this->verifier->verify(substr($header, 7));
        } catch (\Throwable $e) {
            $event->setResponse(new JsonResponse(['error' => 'invalid token: '.$e->getMessage()], 401));

            return;
        }
        $roles = TokenVerifier::roles($claims);
        if (preg_match('#^/(errors|debug)#', $path) && !in_array('admin', $roles, true)) {
            $event->setResponse(new JsonResponse(['error' => 'admin role required'], 403));

            return;
        }
        $request->attributes->set('user', ['name' => $claims['preferred_username'] ?? $claims['sub'], 'roles' => $roles]);
    }
}
