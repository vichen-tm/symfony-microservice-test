<?php

namespace App\Tests\Unit;

use App\OrderBundle\Entity\Order;
use App\OrderBundle\Entity\OrderItem;
use App\OrderBundle\Exception\InvalidOrderTransitionException;
use App\SharedBundle\Enum\OrderStatus;
use PHPUnit\Framework\TestCase;

final class OrderEntityTest extends TestCase
{
    public function testNewOrderStartsPending(): void
    {
        $order = new Order('John Doe', 'order-1');

        self::assertSame('order-1', $order->getId());
        self::assertSame('John Doe', $order->getCustomerName());
        self::assertSame(OrderStatus::PENDING, $order->getStatus());
        self::assertNull($order->getRejectReason());
        self::assertCount(0, $order->getItems());
    }

    public function testCanConfirmPendingOrder(): void
    {
        $order = new Order('John Doe');

        $order->confirm();

        self::assertSame(OrderStatus::CONFIRMED, $order->getStatus());
    }

    public function testCanRejectPendingOrderWithReason(): void
    {
        $order = new Order('John Doe');

        $order->reject('insufficient_stock');

        self::assertSame(OrderStatus::REJECTED, $order->getStatus());
        self::assertSame('insufficient_stock', $order->getRejectReason());
    }

    public function testCanCancelConfirmedOrder(): void
    {
        $order = new Order('John Doe');

        $order->confirm();
        $order->startCancellation();
        $order->completeCancellation();

        self::assertSame(OrderStatus::CANCELLED, $order->getStatus());
    }

    public function testCannotCancelPendingOrder(): void
    {
        $order = new Order('John Doe');

        $this->expectException(InvalidOrderTransitionException::class);
        $this->expectExceptionMessage('Invalid order status transition: PENDING');

        $order->startCancellation();
    }

    public function testCannotConfirmRejectedOrder(): void
    {
        $order = new Order('John Doe');
        $order->reject('insufficient_stock');

        $this->expectException(InvalidOrderTransitionException::class);
        $this->expectExceptionMessage('Invalid order status transition: REJECTED');

        $order->confirm();
    }

    public function testAddsItems(): void
    {
        $order = new Order('John Doe');
        $item = new OrderItem(
            order: $order,
            productId: 'product-1',
            productName: 'Coffee Mug',
            productPrice: '12.99',
            requestedQuantity: 2,
        );

        $order->addItem($item);

        self::assertCount(1, $order->getItems());
        self::assertSame($item, $order->getItems()->first());
    }
}
