<?php

namespace App\OrderBundle\Repository;

use App\OrderBundle\Entity\Order;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Doctrine infrastructure adapter. Exists only for entity metadata mapping
 * (ServiceEntityRepository). All query logic lives in OrderFinder
 * (application query layer).
 *
 * Do not inject this class into controllers, commands, or handlers — use
 * OrderFinder for reads, EntityManagerInterface for writes.
 */
class OrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Order::class);
    }
}
