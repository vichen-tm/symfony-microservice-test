<?php

declare(strict_types=1);

namespace App\Tests\Product\Http;

use App\Tests\Product\Support\ProductIntegrationTestCase;
use Symfony\Component\HttpFoundation\Response;

final class ListProductsActionTest extends ProductIntegrationTestCase
{
    private const ID_A = 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa';
    private const ID_B = 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb';
    private const ID_C = 'cccccccc-cccc-4ccc-8ccc-cccccccccccc';

    public function testReturns200WithProductsAndNullNextCursorWhenAllFit(): void
    {
        $this->insertProduct(self::ID_A, name: 'Product A');
        $this->insertProduct(self::ID_B, name: 'Product B');

        $body = $this->json('GET', '/api/v1/products');

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertCount(2, $body['data']);
        self::assertNull($body['pagination']['nextCursor']);
        self::assertSame(self::ID_A, $body['data'][0]['id']);
        self::assertSame(self::ID_B, $body['data'][1]['id']);
    }

    public function testCursorPaginationReturnsCorrectPages(): void
    {
        $this->insertProduct(self::ID_A, name: 'Product A');
        $this->insertProduct(self::ID_B, name: 'Product B');
        $this->insertProduct(self::ID_C, name: 'Product C');

        $page1 = $this->json('GET', '/api/v1/products?limit=2');

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertCount(2, $page1['data']);
        self::assertSame(self::ID_B, $page1['pagination']['nextCursor']);

        $cursor = $page1['pagination']['nextCursor'];
        $page2  = $this->json('GET', '/api/v1/products?limit=2&cursor=' . $cursor);

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertCount(1, $page2['data']);
        self::assertSame(self::ID_C, $page2['data'][0]['id']);
        self::assertNull($page2['pagination']['nextCursor']);
    }
}
