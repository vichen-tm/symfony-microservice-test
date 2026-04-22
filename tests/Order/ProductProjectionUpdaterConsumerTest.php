<?php

declare(strict_types=1);

namespace App\Tests\Order;

use App\OrderBundle\Consumer\ProductProjectionUpdaterConsumer;
use App\SharedBundle\Message\Event\ProductUpsertedV1;
use App\Tests\Order\Support\OrderIntegrationTestCase;

final class ProductProjectionUpdaterConsumerTest extends OrderIntegrationTestCase
{
    private const PRODUCT_ID      = '11111111-1111-4111-8111-111111111111';
    private const CORRELATION_ID  = '22222222-2222-4222-8222-222222222222';
    private const MESSAGE_ID = '33333333-3333-4333-8333-333333333333';

    private ProductProjectionUpdaterConsumer $consumer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->consumer = static::getContainer()->get(ProductProjectionUpdaterConsumer::class);
    }

    public function testCreatesNewProjectionWhenNoneExists(): void
    {
        ($this->consumer)($this->makeMessage(
            messageId: self::MESSAGE_ID,
            name:      'Coffee Mug',
            price:     '12.99',
            quantity:  50,
        ));

        $projection = $this->findProductProjection(self::PRODUCT_ID);
        self::assertSame(self::PRODUCT_ID, $projection->getId());
        self::assertSame('Coffee Mug', $projection->getName());
        self::assertSame('12.99', $projection->getPrice());
        self::assertSame(50, $projection->getQuantity());
    }

    public function testUpdatesExistingProjection(): void
    {
        $this->insertProductProjection(self::PRODUCT_ID, name: 'Old Name', price: '5.00', quantity: 5);

        ($this->consumer)($this->makeMessage(
            messageId: self::MESSAGE_ID,
            name:      'New Name',
            price:     '9.99',
            quantity:  20,
        ));

        $projection = $this->findProductProjection(self::PRODUCT_ID);
        self::assertSame('New Name', $projection->getName());
        self::assertSame('9.99', $projection->getPrice());
        self::assertSame(20, $projection->getQuantity());
    }

    public function testDuplicateMessageDoesNotOverwriteProjection(): void
    {
        $firstMessage = $this->makeMessage(
            messageId: self::MESSAGE_ID,
            name:      'First Write',
            price:     '10.00',
            quantity:  10,
        );
        $duplicateMessage = $this->makeMessage(
            messageId: self::MESSAGE_ID,
            name:      'Should Not Apply',
            price:     '99.99',
            quantity:  999,
        );

        ($this->consumer)($firstMessage);
        ($this->consumer)($duplicateMessage);

        $projection = $this->findProductProjection(self::PRODUCT_ID);
        self::assertSame('First Write', $projection->getName());
        self::assertSame('10.00', $projection->getPrice());
        self::assertSame(10, $projection->getQuantity());
    }

    private function makeMessage(
        string $messageId,
        string $name,
        string $price,
        int    $quantity,
    ): ProductUpsertedV1 {
        return new ProductUpsertedV1(
            messageId:     $messageId,
            correlationId: self::CORRELATION_ID,
            productId:     self::PRODUCT_ID,
            name:          $name,
            price:         $price,
            quantity:      $quantity,
            updatedAt:     (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM),
        );
    }
}
