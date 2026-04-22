<?php

namespace App\SharedBundle\Outbox;

use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Uid\Uuid;

abstract class AbstractOutboxService implements OutboxServiceInterface
{
    public function __construct(
        private readonly SerializerInterface $serializer,
    ) {}

    public function store(
        string $aggregateType,
        string $aggregateId,
        string $eventType,
        object $message,
    ): void {
        $payload = $this->serializer->normalize($message);

        $outboxMessage = $this->createOutboxMessage(
            id: Uuid::v4()->toRfc4122(),
            aggregateType: $aggregateType,
            aggregateId: $aggregateId,
            eventType: $eventType,
            payload: $payload,
        );

        $this->persist($outboxMessage);
    }

    /**
     * Creates the bundle-specific OutboxMessage entity.
     * Each bundle owns its own entity with an identical structure.
     */
    abstract protected function createOutboxMessage(
        string $id,
        string $aggregateType,
        string $aggregateId,
        string $eventType,
        array $payload,
    ): object;

    /**
     * Persists via the bundle-specific EntityManager.
     * Does NOT flush — flushing is the caller's responsibility within the transaction.
     */
    abstract protected function persist(object $outboxMessage): void;
}
