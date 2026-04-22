<?php

namespace App\OrderBundle\Query;

use App\OrderBundle\Entity\ProductProjection;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Application query service for ProductProjection reads.
 *
 * ProductProjection is a local read-model (denormalised cache of the Product catalogue).
 * All reads of projections go through this Finder — not directly via EntityManager.
 */
class ProductProjectionFinder
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {}

    public function findById(string $id): ?ProductProjection
    {
        return $this->em->find(ProductProjection::class, $id);
    }

    /**
     * @param string[] $ids
     * @return ProductProjection[]
     */
    public function findByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return $this->em->createQueryBuilder()
            ->select('p')
            ->from(ProductProjection::class, 'p')
            ->where('p.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult();
    }
}
