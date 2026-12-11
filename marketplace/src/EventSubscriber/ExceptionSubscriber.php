<?php

namespace App\EventSubscriber;

use App\Service\ErrorReporter;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;

/** JSON errors. Client errors are answered as they are; anything else is captured as an error event. */
final class ExceptionSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly ErrorReporter $reporter)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::EXCEPTION => 'onException'];
    }

    public function onException(ExceptionEvent $event): void
    {
        $e = $event->getThrowable();
        if ($e instanceof HttpExceptionInterface && $e->getStatusCode() < 500) {
            $event->setResponse(new JsonResponse(['error' => $e->getMessage()], $e->getStatusCode()));

            return;
        }
        if ($e instanceof \InvalidArgumentException || $e instanceof \DomainException) {
            $event->setResponse(new JsonResponse(['error' => $e->getMessage()], 422));

            return;
        }
        $captured = $this->reporter->capture($e, $event->getRequest());
        $event->setResponse(new JsonResponse(['error' => 'internal error', 'event_id' => $captured['event_id']], 500));
    }
}
