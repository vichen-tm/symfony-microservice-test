<?php

namespace App\Tests\Product;

use App\ProductBundle\Action\Dto\Input\CreateProductInputDto;
use App\ProductBundle\Operation\CreateProductOperation;
use App\ProductBundle\Operation\UpdateProductOperation;
use App\SharedBundle\Enum\AggregateType;
use App\SharedBundle\Message\Event\ProductUpsertedV1;
use App\SharedBundle\Messenger\CorrelationIdProvider;
use App\Tests\Product\Support\ProductIntegrationTestCase;

final class ProductOperationsOutboxTest extends ProductIntegrationTestCase
{
    private const CORRELATION_ID = '11111111-1111-4111-8111-111111111111';

    protected function setUp(): void
    {
        parent::setUp();

        static::getContainer()->get(CorrelationIdProvider::class)->set(self::CORRELATION_ID);
    }

    public function testCreateProductPersistsProductAndStoresUpsertedOutboxMessage(): void
    {
        $dto = new CreateProductInputDto();
        $dto->name = 'Coffee Mug';
        $dto->price = '12.99';
        $dto->quantity = 50;

        $product = static::getContainer()->get(CreateProductOperation::class)($dto);

        $persisted = $this->findProduct($product->getId());
        self::assertSame('Coffee Mug', $persisted->getName());
        self::assertSame('12.99', $persisted->getPrice());
        self::assertSame(50, $persisted->getQuantity());

        $outbox = $this->singleOutboxMessage();
        self::assertSame(AggregateType::PRODUCT->value, $outbox->getAggregateType());
        self::assertSame($product->getId(), $outbox->getAggregateId());
        self::assertSame(ProductUpsertedV1::class, $outbox->getEventType());
        self::assertNull($outbox->getPublishedAt());
        self::assertSame(self::CORRELATION_ID, $outbox->getPayload()['correlationId']);
        self::assertSame($product->getId(), $outbox->getPayload()['productId']);
        self::assertSame('Coffee Mug', $outbox->getPayload()['name']);
        self::assertSame('12.99', $outbox->getPayload()['price']);
        self::assertSame(50, $outbox->getPayload()['quantity']);
    }

    public function testUpdateProductPersistsChangesAndStoresUpsertedOutboxMessage(): void
    {
        $product = $this->insertProduct('00000000-0000-0000-0000-000000000201', name: 'Old Mug', price: '9.99', quantity: 10);

        $product->setName('Updated Mug');
        $product->setPrice('14.50');
        $product->setQuantity(7);

        $updated = static::getContainer()->get(UpdateProductOperation::class)($product);

        $persisted = $this->findProduct($updated->getId());
        self::assertSame('Updated Mug', $persisted->getName());
        self::assertSame('14.50', $persisted->getPrice());
        self::assertSame(7, $persisted->getQuantity());

        $outbox = $this->singleOutboxMessage();
        self::assertSame(AggregateType::PRODUCT->value, $outbox->getAggregateType());
        self::assertSame($updated->getId(), $outbox->getAggregateId());
        self::assertSame(ProductUpsertedV1::class, $outbox->getEventType());
        self::assertNull($outbox->getPublishedAt());
        self::assertSame(self::CORRELATION_ID, $outbox->getPayload()['correlationId']);
        self::assertSame($updated->getId(), $outbox->getPayload()['productId']);
        self::assertSame('Updated Mug', $outbox->getPayload()['name']);
        self::assertSame('14.50', $outbox->getPayload()['price']);
        self::assertSame(7, $outbox->getPayload()['quantity']);
    }
}
