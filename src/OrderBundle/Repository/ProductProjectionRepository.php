<?php

namespace App\OrderBundle\Repository;

use App\OrderBundle\Entity\ProductProjection;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ProductProjectionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry, )
    {
        parent::__construct($registry, ProductProjection::class);
    }
}
