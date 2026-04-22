<?php

declare(strict_types=1);

namespace App\Tests\Product;

use App\ProductBundle\Consumer\CompensateStockConsumer;
use App\SharedBundle\Dto\StockItemDto;
use App\SharedBundle\Enum\AggregateType;
use App\SharedBundle\Message\Command\CompensateStockRequestedV1;
use App\SharedBundle\Message\Event\ProductUpsertedV1;
use App\SharedBundle\Message\Event\StockCompensatedV1;
use App\Tests\Product\Support\ProductIntegrationTestCase;

final class CompensateStockConsumerTest extends ProductIntegrationTestCase
{
    private const CORRELATION_ID = 'eeeeeeee-eeee-4eee-8eee-eeeeeeeeeeee';
    private const ORDER_ID       = 'ffffffff-ffff-4fff-8fff-ffffffffffff';
    private const PRODUCT_ID     = 'abababab-abab-4aba-8aba-abababababab';
    private const MESSAGE_ID     = 'cdcdcdcd-cdcd-4cdc-8cdc-cdcdcdcdcdcd';

    private CompensateStockConsumer $consumer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->consumer = static::getContainer()->get(CompensateStockConsumer::class);
    }

    public function testCompensationRestoresStockAndWritesBothOutboxMessages(): void
    {
        $this->insertProduct(self::PRODUCT_ID, quantity: 7);

        ($this->consumer)($this->makeMessage(quantity: 3));

        self::assertSame(10, $this->productQuantity(self::PRODUCT_ID));

        $messages = $this->allOutboxMessages();
        self::assertCount(2, $messages);

        $compensated = $this->findOutboxByEventType($messages, StockCompensatedV1::class);
        self::assertSame(AggregateType::PRODUCT->value, $compensated->getAggregateType());
        self::assertSame(self::ORDER_ID, $compensated->getAggregateId());
        self::assertSame(self::CORRELATION_ID, $compensated->getPayload()['correlationId']);
        self::assertSame(self::ORDER_ID, $compensated->getPayload()['orderId']);
        self::assertNull($compensated->getPublishedAt());

        $upserted = $this->findOutboxByEventType($messages, ProductUpsertedV1::class);
        self::assertSame(AggregateType::PRODUCT->value, $upserted->getAggregateType());
        self::assertSame(self::PRODUCT_ID, $upserted->getAggregateId());
        self::assertSame(self::PRODUCT_ID, $upserted->getPayload()['productId']);
        self::assertSame(10, $upserted->getPayload()['quantity']);
        self::assertNull($upserted->getPublishedAt());
    }

    public function testDuplicateMessageDoesNotRestoreStockAgain(): void
    {
        $this->insertProduct(self::PRODUCT_ID, quantity: 7);
        $message = $this->makeMessage(quantity: 3);

        ($this->consumer)($message);
        ($this->consumer)($message);

        self::assertSame(10, $this->productQuantity(self::PRODUCT_ID));
        self::assertCount(2, $this->allOutboxMessages());
    }

    private function makeMessage(int $quantity): CompensateStockRequestedV1
    {
        return new CompensateStockRequestedV1(
            messageId:     self::MESSAGE_ID,
            correlationId: self::CORRELATION_ID,
            orderId:       self::ORDER_ID,
            items:         [new StockItemDto(self::PRODUCT_ID, $quantity)],
        );
    }
}
