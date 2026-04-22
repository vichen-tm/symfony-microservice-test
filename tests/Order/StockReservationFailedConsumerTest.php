<?php

declare(strict_types=1);

namespace App\Tests\Order;

use App\OrderBundle\Consumer\StockReservationFailedConsumer;
use App\SharedBundle\Enum\OrderStatus;
use App\SharedBundle\Message\Event\StockReservationFailedV1;
use App\Tests\Order\Support\OrderIntegrationTestCase;

final class StockReservationFailedConsumerTest extends OrderIntegrationTestCase
{
    private const CORRELATION_ID = '88888888-8888-4888-8888-888888888888';
    private const MESSAGE_ID     = '99999999-9999-4999-8999-999999999999';
    private const UNKNOWN_ORDER  = 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa';

    private StockReservationFailedConsumer $consumer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->consumer = static::getContainer()->get(StockReservationFailedConsumer::class);
    }

    public function testTransitionsPendingOrderToRejected(): void
    {
        $order = $this->persistOrder(OrderStatus::PENDING);

        ($this->consumer)($this->makeMessage($order->getId(), reason: 'insufficient_stock'));

        self::assertSame(OrderStatus::REJECTED, $this->findOrder($order->getId())->getStatus());
    }

    public function testIgnoresUnknownOrder(): void
    {
        ($this->consumer)($this->makeMessage(self::UNKNOWN_ORDER, reason: 'insufficient_stock'));

        self::assertSame(0, $this->ordersCount());
        self::assertSame(1, $this->processedMessagesCount());
    }

    public function testIgnoresOrderNotInPendingStatus(): void
    {
        $order = $this->persistOrder(OrderStatus::CONFIRMED);

        ($this->consumer)($this->makeMessage($order->getId(), reason: 'insufficient_stock'));

        self::assertSame(OrderStatus::CONFIRMED, $this->findOrder($order->getId())->getStatus());
        self::assertSame(1, $this->processedMessagesCount());
    }

    public function testDuplicateMessageDoesNotProcessAgain(): void
    {
        $order = $this->persistOrder(OrderStatus::PENDING);
        $message = $this->makeMessage($order->getId(), reason: 'insufficient_stock');

        ($this->consumer)($message);
        ($this->consumer)($message);

        self::assertSame(OrderStatus::REJECTED, $this->findOrder($order->getId())->getStatus());
        self::assertSame(1, $this->processedMessagesCount());
    }

    private function makeMessage(string $orderId, string $reason): StockReservationFailedV1
    {
        return new StockReservationFailedV1(
            messageId:     self::MESSAGE_ID,
            correlationId: self::CORRELATION_ID,
            orderId:       $orderId,
            reason:        $reason,
        );
    }
}
