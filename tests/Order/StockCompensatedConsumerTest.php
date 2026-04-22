<?php

declare(strict_types=1);

namespace App\Tests\Order;

use App\OrderBundle\Consumer\StockCompensatedConsumer;
use App\SharedBundle\Enum\OrderStatus;
use App\SharedBundle\Message\Event\StockCompensatedV1;
use App\Tests\Order\Support\OrderIntegrationTestCase;

final class StockCompensatedConsumerTest extends OrderIntegrationTestCase
{
    private const CORRELATION_ID = 'a1a1a1a1-a1a1-4a1a-8a1a-a1a1a1a1a1a1';
    private const MESSAGE_ID     = 'b2b2b2b2-b2b2-4b2b-8b2b-b2b2b2b2b2b2';
    private const UNKNOWN_ORDER  = 'c3c3c3c3-c3c3-4c3c-8c3c-c3c3c3c3c3c3';

    private StockCompensatedConsumer $consumer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->consumer = static::getContainer()->get(StockCompensatedConsumer::class);
    }

    public function testTransitionsCancellingOrderToCancelled(): void
    {
        $order = $this->persistOrder(OrderStatus::CANCELLING);

        ($this->consumer)($this->makeMessage($order->getId()));

        self::assertSame(OrderStatus::CANCELLED, $this->findOrder($order->getId())->getStatus());
    }

    public function testIgnoresUnknownOrder(): void
    {
        ($this->consumer)($this->makeMessage(self::UNKNOWN_ORDER));

        self::assertSame(0, $this->ordersCount());
        self::assertSame(1, $this->processedMessagesCount());
    }

    public function testIgnoresOrderNotInCancellingStatus(): void
    {
        $order = $this->persistOrder(OrderStatus::PENDING);

        ($this->consumer)($this->makeMessage($order->getId()));

        self::assertSame(OrderStatus::PENDING, $this->findOrder($order->getId())->getStatus());
        self::assertSame(1, $this->processedMessagesCount());
    }

    public function testDuplicateMessageDoesNotProcessAgain(): void
    {
        $order = $this->persistOrder(OrderStatus::CANCELLING);
        $message = $this->makeMessage($order->getId());

        ($this->consumer)($message);
        ($this->consumer)($message);

        self::assertSame(OrderStatus::CANCELLED, $this->findOrder($order->getId())->getStatus());
        self::assertSame(1, $this->processedMessagesCount());
    }

    private function makeMessage(string $orderId): StockCompensatedV1
    {
        return new StockCompensatedV1(
            messageId:     self::MESSAGE_ID,
            correlationId: self::CORRELATION_ID,
            orderId:       $orderId,
        );
    }
}
