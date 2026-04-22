<?php

namespace App\ProductBundle\Query;

use App\ProductBundle\Entity\OutboxMessage;
use App\SharedBundle\Outbox\OutboxReaderInterface;
use Doctrine\ORM\EntityManagerInterface;

final class ProductOutboxReader implements OutboxReaderInterface
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {}

    /**
     * @return OutboxMessage[]
     */
    public function findUnpublished(int $limit): array
    {
        return $this->em->createQueryBuilder()
            ->select('o')
            ->from(OutboxMessage::class, 'o')
            ->where('o.publishedAt IS NULL')
            ->orderBy('o.createdAt', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
