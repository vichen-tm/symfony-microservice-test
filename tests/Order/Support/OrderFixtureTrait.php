<?php

namespace App\Tests\Order\Support;

use App\OrderBundle\Entity\Order;
use App\OrderBundle\Entity\OrderItem;
use App\SharedBundle\Enum\OrderStatus;

trait OrderFixtureTrait
{
    protected function persistOrderWithItem(
        OrderStatus $status = OrderStatus::PENDING,
        string $customerName = 'Test Customer',
        string $productId = '00000000-0000-0000-0000-000000000001',
        string $productName = 'Test Product',
        string $productPrice = '10.00',
        int $requestedQuantity = 1,
    ): Order {
        $order = new Order($customerName);
        $order->addItem(new OrderItem(
            order:             $order,
            productId:         $productId,
            productName:       $productName,
            productPrice:      $productPrice,
            requestedQuantity: $requestedQuantity,
        ));

        $this->moveOrderTo($order, $status);
        $this->em->persist($order);
        $this->em->flush();

        return $order;
    }

    protected function persistOrder(OrderStatus $status): Order
    {
        $order = new Order('Test Customer');

        $this->moveOrderTo($order, $status);
        $this->em->persist($order);
        $this->em->flush();

        return $order;
    }

    private function moveOrderTo(Order $order, OrderStatus $status): void
    {
        if (in_array($status, [OrderStatus::CONFIRMED, OrderStatus::CANCELLING, OrderStatus::CANCELLED], true)) {
            $order->confirm();
        }

        if ($status === OrderStatus::REJECTED) {
            $order->reject('test_reason');
        }

        if (in_array($status, [OrderStatus::CANCELLING, OrderStatus::CANCELLED], true)) {
            $order->startCancellation();
        }

        if ($status === OrderStatus::CANCELLED) {
            $order->completeCancellation();
        }
    }
}
