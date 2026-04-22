<?php

declare(strict_types=1);

namespace App\Tests\Product\Http;

use App\Tests\Product\Support\ProductIntegrationTestCase;
use Symfony\Component\HttpFoundation\Response;

final class ShowProductActionTest extends ProductIntegrationTestCase
{
    private const PRODUCT_ID = 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa';

    public function testReturns200WithProductDataOnSuccess(): void
    {
        $this->insertProduct(self::PRODUCT_ID, name: 'Coffee Mug', price: '12.99', quantity: 50);

        $body = $this->json('GET', '/api/v1/products/' . self::PRODUCT_ID);

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertSame(self::PRODUCT_ID, $body['id']);
        self::assertSame('Coffee Mug', $body['name']);
        self::assertSame('12.99', $body['price']);
        self::assertSame(50, $body['quantity']);
    }

    public function testReturns404WhenProductDoesNotExist(): void
    {
        $body = $this->json('GET', '/api/v1/products/' . self::PRODUCT_ID);

        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        self::assertSame('PRODUCT_NOT_FOUND', $body['error']['code']);
    }
}
