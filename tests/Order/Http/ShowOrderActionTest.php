<?php

declare(strict_types=1);

namespace App\Tests\Order\Http;

use App\SharedBundle\Enum\OrderStatus;
use App\Tests\Order\Support\OrderIntegrationTestCase;
use Symfony\Component\HttpFoundation\Response;

final class ShowOrderActionTest extends OrderIntegrationTestCase
{
    private const NONEXISTENT_ID = 'ffffffff-ffff-4fff-8fff-ffffffffffff';

    public function testReturns200WithOrderDataOnSuccess(): void
    {
        $order = $this->persistOrder(OrderStatus::PENDING);

        $body = $this->json('GET', '/api/v1/orders/' . $order->getId());

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertSame($order->getId(), $body['orderId']);
        self::assertSame('Test Customer', $body['customerName']);
        self::assertSame(OrderStatus::PENDING->value, $body['status']);
        self::assertIsArray($body['items']);
        self::assertArrayHasKey('createdAt', $body);
    }

    public function testReturns404WhenOrderDoesNotExist(): void
    {
        $body = $this->json('GET', '/api/v1/orders/' . self::NONEXISTENT_ID);

        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        self::assertSame('ORDER_NOT_FOUND', $body['error']['code']);
    }
}
