<?php

declare(strict_types=1);

namespace App\Tests\Product\Http;

use App\Tests\Product\Support\ProductIntegrationTestCase;
use Symfony\Component\HttpFoundation\Response;

final class UpdateProductActionTest extends ProductIntegrationTestCase
{
    private const PRODUCT_ID     = 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb';
    private const NONEXISTENT_ID = 'ffffffff-ffff-4fff-8fff-ffffffffffff';

    public function testReturns200WithUpdatedProductDataOnSuccess(): void
    {
        $this->insertProduct(self::PRODUCT_ID, name: 'Old Name', price: '9.99', quantity: 5);

        $body = $this->json('PUT', '/api/v1/products/' . self::PRODUCT_ID, [
            'name'     => 'New Name',
            'price'    => '14.50',
            'quantity' => 20,
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertSame(self::PRODUCT_ID, $body['id']);
        self::assertSame('New Name', $body['name']);
        self::assertSame('14.50', $body['price']);
        self::assertSame(20, $body['quantity']);
    }

    public function testReturns404WhenProductDoesNotExist(): void
    {
        $body = $this->json('PUT', '/api/v1/products/' . self::NONEXISTENT_ID, [
            'name'     => 'Anything',
            'price'    => '1.00',
            'quantity' => 1,
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        self::assertSame('PRODUCT_NOT_FOUND', $body['error']['code']);
    }

    public function testReturnsValidationErrorWhenBodyIsEmpty(): void
    {
        $body = $this->json('PUT', '/api/v1/products/' . self::PRODUCT_ID);

        self::assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
        self::assertSame('VALIDATION_ERROR', $body['error']['code']);
        self::assertArrayHasKey('name', $body['error']['details']);
        self::assertArrayHasKey('price', $body['error']['details']);
    }
}
