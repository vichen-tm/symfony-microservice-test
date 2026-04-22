<?php

namespace App\SharedBundle\Messenger;

use Symfony\Component\Uid\Uuid;

/**
 * Holds the current correlationId for the duration of a single request or message handling.
 *
 * Populated by two infrastructure components:
 *   - CorrelationIdRequestListener  (HTTP context)  → reads X-Correlation-ID header
 *   - CorrelationIdMiddleware        (Messenger)     → reads message->correlationId
 *
 * get() always returns a valid string. If neither component set the id before the call,
 * a fallback UUID is generated lazily and a warning should be logged in production — it
 * means a request or message arrived without a correlationId which should never happen.
 */
final class CorrelationIdProvider
{
    private ?string $current = null;

    public function set(string $id): void
    {
        $this->current = $id;
    }

    /**
     * Returns the current correlationId.
     *
     * NOTE (prod): if $current is null here it means the listener/middleware did not fire —
     * log a warning (e.g. via a Monolog channel) so the gap is visible in observability tools.
     * The fallback UUID prevents a crash but hides the trace.
     */
    public function get(): string
    {
        return $this->current ??= Uuid::v4()->toRfc4122();
    }

    public function reset(): void
    {
        $this->current = null;
    }
}
