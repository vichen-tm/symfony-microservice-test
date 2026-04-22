<?php

declare(strict_types=1);

namespace App\Tests\Order;

use App\OrderBundle\Consumer\StockReservedConsumer;
use App\SharedBundle\Enum\OrderStatus;
use App\SharedBundle\Message\Event\StockReservedV1;
use App\Tests\Order\Support\OrderIntegrationTestCase;

final class StockReservedConsumerTest extends OrderIntegrationTestCase
{
    private const CORRELATION_ID = '55555555-5555-4555-8555-555555555555';
    private const MESSAGE_ID     = '66666666-6666-4666-8666-666666666666';
    private const UNKNOWN_ORDER  = '77777777-7777-4777-8777-777777777777';

    private StockReservedConsumer $consumer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->consumer = static::getContainer()->get(StockReservedConsumer::class);
    }

    public function testTransitionsPendingOrderToConfirmed(): void
    {
        $order = $this->persistOrder(OrderStatus::PENDING);

        ($this->consumer)($this->makeMessage($order->getId()));

        self::assertSame(OrderStatus::CONFIRMED, $this->findOrder($order->getId())->getStatus());
    }

    public function testIgnoresUnknownOrder(): void
    {
        ($this->consumer)($this->makeMessage(self::UNKNOWN_ORDER));

        self::assertSame(0, $this->ordersCount());
    }

    public function testIgnoresOrderNotInPendingStatus(): void
    {
        $order = $this->persistOrder(OrderStatus::CONFIRMED);

        ($this->consumer)($this->makeMessage($order->getId()));

        self::assertSame(OrderStatus::CONFIRMED, $this->findOrder($order->getId())->getStatus());
    }

    public function testDuplicateMessageDoesNotProcessAgain(): void
    {
        $order = $this->persistOrder(OrderStatus::PENDING);
        $message = $this->makeMessage($order->getId());

        ($this->consumer)($message);
        ($this->consumer)($message);

        self::assertSame(OrderStatus::CONFIRMED, $this->findOrder($order->getId())->getStatus());
        self::assertSame(1, $this->processedMessagesCount());
    }

    private function makeMessage(string $orderId): StockReservedV1
    {
        return new StockReservedV1(
            messageId:     self::MESSAGE_ID,
            correlationId: self::CORRELATION_ID,
            orderId:       $orderId,
        );
    }
}
