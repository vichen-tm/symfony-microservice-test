<?php

namespace App\SharedBundle\Messenger;

use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Best-effort dispatch after commit.
 *
 * Delivery is still guaranteed by the outbox.
 */
final class ReactiveMessageDispatcher
{
    public function __construct(
        private readonly MessageBusInterface $messageBus,
    ) {}

    public function fireAndForget(object $message): void
    {
        try {
            $this->messageBus->dispatch($message);
        } catch (\Throwable) {
            // Outbox delivery remains the source of truth.
        }
    }
}
