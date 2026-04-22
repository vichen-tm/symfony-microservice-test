<?php

namespace App\SharedBundle\Outbox;

interface OutboxServiceInterface
{
    /**
     * Persists a message to the outbox table.
     * Must be called inside the caller's transaction.
     * Does NOT flush — flushing is the caller's responsibility.
     *
     * @param string $aggregateType  Aggregate type ("Product", "Order")
     * @param string $aggregateId    Aggregate ID
     * @param string $eventType      Fully-qualified message class name
     * @param object $message        Message object to serialize
     */
    public function store(
        string $aggregateType,
        string $aggregateId,
        string $eventType,
        object $message,
    ): void;
}
