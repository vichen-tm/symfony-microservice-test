<?php

declare(strict_types=1);

namespace App\Tests\Order\Http;

use App\Tests\Order\Support\OrderIntegrationTestCase;
use Symfony\Component\HttpFoundation\Response;

final class ListOrdersActionTest extends OrderIntegrationTestCase
{
    private const ID_A = 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa';
    private const ID_B = 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb';
    private const ID_C = 'cccccccc-cccc-4ccc-8ccc-cccccccccccc';

    public function testReturns200WithOrdersAndNullNextCursorWhenAllFit(): void
    {
        $this->persistOrderWithId(self::ID_A, customerName: 'Alice');
        $this->persistOrderWithId(self::ID_B, customerName: 'Bob');

        $body = $this->json('GET', '/api/v1/orders');

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertCount(2, $body['data']);
        self::assertNull($body['pagination']['nextCursor']);
        self::assertSame(self::ID_A, $body['data'][0]['orderId']);
        self::assertSame(self::ID_B, $body['data'][1]['orderId']);
    }

    public function testCursorPaginationReturnsCorrectPages(): void
    {
        $this->persistOrderWithId(self::ID_A, customerName: 'Alice');
        $this->persistOrderWithId(self::ID_B, customerName: 'Bob');
        $this->persistOrderWithId(self::ID_C, customerName: 'Carol');

        $page1 = $this->json('GET', '/api/v1/orders?limit=2');

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertCount(2, $page1['data']);
        self::assertSame(self::ID_B, $page1['pagination']['nextCursor']);

        $cursor = $page1['pagination']['nextCursor'];
        $page2  = $this->json('GET', '/api/v1/orders?limit=2&cursor=' . $cursor);

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertCount(1, $page2['data']);
        self::assertSame(self::ID_C, $page2['data'][0]['orderId']);
        self::assertNull($page2['pagination']['nextCursor']);
    }
}
