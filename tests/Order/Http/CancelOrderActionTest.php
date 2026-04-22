<?php

declare(strict_types=1);

namespace App\Tests\Order\Http;

use App\SharedBundle\Enum\OrderStatus;
use App\Tests\Order\Support\OrderIntegrationTestCase;
use Symfony\Component\HttpFoundation\Response;

final class CancelOrderActionTest extends OrderIntegrationTestCase
{
    private const PRODUCT_ID     = '11111111-1111-4111-8111-111111111111';
    private const NONEXISTENT_ID = 'ffffffff-ffff-4fff-8fff-ffffffffffff';

    public function testReturns200WithCancellingStatusOnSuccess(): void
    {
        $order = $this->persistOrderWithItem(
            status:    OrderStatus::CONFIRMED,
            productId: self::PRODUCT_ID,
        );

        $body = $this->json('POST', '/api/v1/orders/' . $order->getId() . '/cancel');

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertSame($order->getId(), $body['orderId']);
        self::assertSame(OrderStatus::CANCELLING->value, $body['status']);
    }

    public function testReturns409WhenOrderStatusDoesNotAllowCancellation(): void
    {
        $order = $this->persistOrder(OrderStatus::PENDING);

        $body = $this->json('POST', '/api/v1/orders/' . $order->getId() . '/cancel');

        self::assertResponseStatusCodeSame(Response::HTTP_CONFLICT);
        self::assertSame('INVALID_ORDER_STATUS', $body['error']['code']);
        self::assertSame(OrderStatus::PENDING->value, $body['error']['details']['currentStatus']);
    }

    public function testReturns404WhenOrderDoesNotExist(): void
    {
        $body = $this->json('POST', '/api/v1/orders/' . self::NONEXISTENT_ID . '/cancel');

        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        self::assertSame('ORDER_NOT_FOUND', $body['error']['code']);
    }
}
