<?php

namespace App\ProductBundle\Repository;

use App\ProductBundle\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Doctrine infrastructure adapter. Exists only for entity metadata mapping.
 * All query logic lives in ProductFinder (application query layer).
 */
class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }
}
