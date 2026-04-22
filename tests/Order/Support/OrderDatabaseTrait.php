<?php

namespace App\Tests\Order\Support;

use App\OrderBundle\Entity\Order;
use App\OrderBundle\Entity\ProcessedMessage;
use App\OrderBundle\Entity\ProductProjection;
use App\SharedBundle\Enum\OrderStatus;

trait OrderDatabaseTrait
{
    protected function resetDatabase(): void
    {
        $this->connection->executeStatement(
            'TRUNCATE TABLE order_items, orders, product_projections, outbox_messages, processed_messages, messenger_messages RESTART IDENTITY CASCADE',
        );
        $this->em->clear();
    }

    protected function insertProductProjection(
        string $id,
        string $name = 'Test product',
        string $price = '10.00',
        int $quantity = 10,
    ): ProductProjection {
        $projection = new ProductProjection($id);
        $projection->setName($name);
        $projection->setPrice($price);
        $projection->setQuantity($quantity);
        $projection->setUpdatedAt(new \DateTimeImmutable());

        $this->em->persist($projection);
        $this->em->flush();

        return $projection;
    }

    protected function findOrder(string $id): Order
    {
        $this->em->clear();

        $order = $this->em->find(Order::class, $id);
        self::assertInstanceOf(Order::class, $order);

        return $order;
    }

    protected function findProductProjection(string $id): ProductProjection
    {
        $this->em->clear();

        $projection = $this->em->find(ProductProjection::class, $id);
        self::assertInstanceOf(ProductProjection::class, $projection);

        return $projection;
    }

    protected function ordersCount(): int
    {
        $this->em->clear();

        return $this->em->getRepository(Order::class)->count([]);
    }

    protected function processedMessagesCount(): int
    {
        $this->em->clear();

        return $this->em->getRepository(ProcessedMessage::class)->count([]);
    }

    protected function persistOrderWithId(
        string $id,
        string $customerName = 'Test Customer',
        OrderStatus $status = OrderStatus::PENDING,
    ): Order {
        $order = new Order($customerName, $id);

        $this->moveOrderTo($order, $status);
        $this->em->persist($order);
        $this->em->flush();

        return $order;
    }
}
