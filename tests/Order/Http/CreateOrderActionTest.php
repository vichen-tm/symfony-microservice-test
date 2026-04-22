<?php

declare(strict_types=1);

namespace App\Tests\Order\Http;

use App\SharedBundle\Enum\OrderStatus;
use App\Tests\Order\Support\OrderIntegrationTestCase;
use Symfony\Component\HttpFoundation\Response;

final class CreateOrderActionTest extends OrderIntegrationTestCase
{
    private const PRODUCT_ID     = 'dddddddd-dddd-4ddd-8ddd-dddddddddddd';
    private const NONEXISTENT_ID = 'eeeeeeee-eeee-4eee-8eee-eeeeeeeeeeee';

    public function testReturns201WithPendingOrderOnSuccess(): void
    {
        $this->insertProductProjection(self::PRODUCT_ID, name: 'Coffee Mug', price: '12.99', quantity: 10);

        $body = $this->json('POST', '/api/v1/orders', [
            'customerName' => 'Jane Doe',
            'items'        => [['productId' => self::PRODUCT_ID, 'quantity' => 2]],
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        self::assertArrayHasKey('orderId', $body);
        self::assertSame('Jane Doe', $body['customerName']);
        self::assertSame(OrderStatus::PENDING->value, $body['status']);
        self::assertCount(1, $body['items']);
        self::assertSame(self::PRODUCT_ID, $body['items'][0]['productId']);
    }

    public function testReturnsValidationErrorWhenBodyIsEmpty(): void
    {
        $body = $this->json('POST', '/api/v1/orders');

        self::assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
        self::assertSame('VALIDATION_ERROR', $body['error']['code']);
        self::assertArrayHasKey('customerName', $body['error']['details']);
    }

    public function testReturnsErrorWhenProductNotInCatalog(): void
    {
        $body = $this->json('POST', '/api/v1/orders', [
            'customerName' => 'Jane Doe',
            'items'        => [['productId' => self::NONEXISTENT_ID, 'quantity' => 1]],
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertSame('PRODUCT_NOT_IN_CATALOG', $body['error']['code']);
    }

    public function testReturnsErrorWhenProjectedStockIsInsufficient(): void
    {
        $this->insertProductProjection(self::PRODUCT_ID, quantity: 1);

        $body = $this->json('POST', '/api/v1/orders', [
            'customerName' => 'Jane Doe',
            'items'        => [['productId' => self::PRODUCT_ID, 'quantity' => 5]],
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertSame('INSUFFICIENT_STOCK', $body['error']['code']);
    }
}
