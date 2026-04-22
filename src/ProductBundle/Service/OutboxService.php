<?php

namespace App\ProductBundle\Service;

use App\ProductBundle\Entity\OutboxMessage;
use App\SharedBundle\Outbox\AbstractOutboxService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Serializer\SerializerInterface;

class OutboxService extends AbstractOutboxService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        SerializerInterface $serializer,
    ) {
        parent::__construct($serializer);
    }

    protected function createOutboxMessage(
        string $id,
        string $aggregateType,
        string $aggregateId,
        string $eventType,
        array $payload,
    ): object {
        return new OutboxMessage($id, $aggregateType, $aggregateId, $eventType, $payload);
    }

    protected function persist(object $outboxMessage): void
    {
        $this->em->persist($outboxMessage);
    }
}
