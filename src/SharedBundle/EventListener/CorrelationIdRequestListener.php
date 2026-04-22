<?php

namespace App\SharedBundle\EventListener;

use App\SharedBundle\Messenger\CorrelationIdProvider;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Uid\Uuid;

#[AsEventListener(event: KernelEvents::REQUEST, priority: 100)]
final class CorrelationIdRequestListener
{
    public function __construct(
        private readonly CorrelationIdProvider $correlationIdProvider,
    ) {}

    public function __invoke(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $correlationId = $event->getRequest()->headers->get('X-Correlation-ID')
            ?? Uuid::v4()->toRfc4122();

        $this->correlationIdProvider->set($correlationId);
    }
}
