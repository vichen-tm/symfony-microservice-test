<?php

declare(strict_types=1);

namespace App\Tests\Product;

use App\ProductBundle\Consumer\ReserveStockConsumer;
use App\SharedBundle\Dto\StockItemDto;
use App\SharedBundle\Enum\AggregateType;
use App\SharedBundle\Message\Command\ReserveStockRequestedV1;
use App\SharedBundle\Message\Event\ProductUpsertedV1;
use App\SharedBundle\Message\Event\StockReservationFailedV1;
use App\SharedBundle\Message\Event\StockReservedV1;
use App\Tests\Product\Support\ProductIntegrationTestCase;

final class ReserveStockConsumerTest extends ProductIntegrationTestCase
{
    private const CORRELATION_ID = 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa';
    private const ORDER_ID       = 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb';
    private const PRODUCT_ID     = 'cccccccc-cccc-4ccc-8ccc-cccccccccccc';
    private const MESSAGE_ID     = 'dddddddd-dddd-4ddd-8ddd-dddddddddddd';

    private ReserveStockConsumer $consumer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->consumer = static::getContainer()->get(ReserveStockConsumer::class);
    }

    public function testSuccessfulReservationDecrementsStockAndWritesBothOutboxMessages(): void
    {
        $this->insertProduct(self::PRODUCT_ID, quantity: 10);

        ($this->consumer)($this->makeMessage(quantity: 3));

        self::assertSame(7, $this->productQuantity(self::PRODUCT_ID));

        $messages = $this->allOutboxMessages();
        self::assertCount(2, $messages);

        $reserved = $this->findOutboxByEventType($messages, StockReservedV1::class);
        self::assertSame(AggregateType::PRODUCT->value, $reserved->getAggregateType());
        self::assertSame(self::ORDER_ID, $reserved->getAggregateId());
        self::assertSame(self::CORRELATION_ID, $reserved->getPayload()['correlationId']);
        self::assertSame(self::ORDER_ID, $reserved->getPayload()['orderId']);
        self::assertNull($reserved->getPublishedAt());

        $upserted = $this->findOutboxByEventType($messages, ProductUpsertedV1::class);
        self::assertSame(AggregateType::PRODUCT->value, $upserted->getAggregateType());
        self::assertSame(self::PRODUCT_ID, $upserted->getAggregateId());
        self::assertSame(self::PRODUCT_ID, $upserted->getPayload()['productId']);
        self::assertSame(7, $upserted->getPayload()['quantity']);
        self::assertNull($upserted->getPublishedAt());
    }

    public function testInsufficientStockWritesFailedOutboxMessageWithoutChangingStock(): void
    {
        $this->insertProduct(self::PRODUCT_ID, quantity: 2);

        ($this->consumer)($this->makeMessage(quantity: 5));

        self::assertSame(2, $this->productQuantity(self::PRODUCT_ID));

        $messages = $this->allOutboxMessages();
        self::assertCount(1, $messages);

        $failed = $messages[0];
        self::assertSame(StockReservationFailedV1::class, $failed->getEventType());
        self::assertSame(AggregateType::PRODUCT->value, $failed->getAggregateType());
        self::assertSame(self::ORDER_ID, $failed->getAggregateId());
        self::assertSame(self::CORRELATION_ID, $failed->getPayload()['correlationId']);
        self::assertSame(self::ORDER_ID, $failed->getPayload()['orderId']);
        self::assertSame('insufficient_stock', $failed->getPayload()['reason']);
        self::assertNull($failed->getPublishedAt());
    }

    public function testDuplicateMessageDoesNotReserveStockAgain(): void
    {
        $this->insertProduct(self::PRODUCT_ID, quantity: 10);
        $message = $this->makeMessage(quantity: 3);

        ($this->consumer)($message);
        ($this->consumer)($message);

        self::assertSame(7, $this->productQuantity(self::PRODUCT_ID));
        self::assertCount(2, $this->allOutboxMessages());
    }

    private function makeMessage(int $quantity): ReserveStockRequestedV1
    {
        return new ReserveStockRequestedV1(
            messageId:     self::MESSAGE_ID,
            correlationId: self::CORRELATION_ID,
            orderId:       self::ORDER_ID,
            items:         [new StockItemDto(self::PRODUCT_ID, $quantity)],
        );
    }
}
