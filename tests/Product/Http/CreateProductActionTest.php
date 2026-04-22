<?php

declare(strict_types=1);

namespace App\Tests\Product\Http;

use App\Tests\Product\Support\ProductIntegrationTestCase;
use Symfony\Component\HttpFoundation\Response;

final class CreateProductActionTest extends ProductIntegrationTestCase
{
    public function testReturns201WithProductDataOnSuccess(): void
    {
        $body = $this->json('POST', '/api/v1/products', [
            'name'     => 'Coffee Mug',
            'price'    => '12.99',
            'quantity' => 50,
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        self::assertArrayHasKey('id', $body);
        self::assertSame('Coffee Mug', $body['name']);
        self::assertSame('12.99', $body['price']);
        self::assertSame(50, $body['quantity']);
        self::assertArrayHasKey('createdAt', $body);
    }

    public function testReturnsValidationErrorWhenBodyIsEmpty(): void
    {
        $body = $this->json('POST', '/api/v1/products');

        self::assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
        self::assertSame('VALIDATION_ERROR', $body['error']['code']);
        self::assertArrayHasKey('name', $body['error']['details']);
        self::assertArrayHasKey('price', $body['error']['details']);
    }
}
