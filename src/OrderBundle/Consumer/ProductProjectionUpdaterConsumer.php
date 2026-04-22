<?php

namespace App\OrderBundle\Consumer;

use App\OrderBundle\Entity\ProductProjection;
use App\OrderBundle\Query\ProductProjectionFinder;
use App\SharedBundle\Message\Event\ProductUpsertedV1;
use App\SharedBundle\Messenger\IdempotencyGuard;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class ProductProjectionUpdaterConsumer
{
    public function __construct(
        private readonly EntityManagerInterface  $em,
        private readonly IdempotencyGuard        $idempotencyGuard,
        private readonly ProductProjectionFinder $productProjectionFinder,
    ) {}

    public function __invoke(ProductUpsertedV1 $message): void
    {
        $this->em->beginTransaction();
        try {
            if (!$this->idempotencyGuard->acquire($message->messageId)) {
                $this->em->rollback();
                return;
            }

            $projection = $this->productProjectionFinder->findById($message->productId);

            if ($projection === null) {
                $projection = new ProductProjection($message->productId);
                $this->em->persist($projection);
            }

            $this->applyProductUpserted($message, $projection);

            $this->em->flush();
            $this->em->commit();
        } catch (\Throwable $e) {
            $this->em->rollback();
            throw $e;
        }
    }

    private function applyProductUpserted(ProductUpsertedV1 $message, ProductProjection $projection): void
    {
        $projection->setName($message->name);
        $projection->setPrice($message->price);
        $projection->setQuantity($message->quantity);
        $projection->setUpdatedAt(new \DateTimeImmutable($message->updatedAt));
    }
}
