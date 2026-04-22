<?php

namespace App\SharedBundle\Messenger;

use App\SharedBundle\Messenger\CorrelationIdProvider;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;

/**
 * Propagates correlationId from an incoming message into CorrelationIdProvider
 * before the handler is invoked, and resets it afterward.
 *
 * Expects the message to have a public string $correlationId property.
 * If the message does not carry one (e.g. internal Symfony messages), the
 * provider keeps whatever was set previously (or falls back to a generated UUID).
 */
final class CorrelationIdMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly CorrelationIdProvider $correlationIdProvider,
    ) {}

    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        $message = $envelope->getMessage();

        if (property_exists($message, 'correlationId') && is_string($message->correlationId)) {
            $this->correlationIdProvider->set($message->correlationId);
        }

        try {
            return $stack->next()->handle($envelope, $stack);
        } finally {
            // Reset after each message so the next one starts clean.
            // Critical for long-running Messenger workers where the container
            // is shared across multiple message dispatches.
            $this->correlationIdProvider->reset();
        }
    }
}
