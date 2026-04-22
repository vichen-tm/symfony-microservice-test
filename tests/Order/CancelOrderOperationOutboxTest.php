<?php

namespace App\Tests\Order;

use App\OrderBundle\Exception\InvalidOrderTransitionException;
use App\OrderBundle\Operation\CancelOrderOperation;
use App\SharedBundle\Enum\AggregateType;
use App\SharedBundle\Enum\OrderStatus;
use App\SharedBundle\Message\Command\CompensateStockRequestedV1;
use App\SharedBundle\Messenger\CorrelationIdProvider;
use App\Tests\Order\Support\OrderIntegrationTestCase;

final class CancelOrderOperationOutboxTest extends OrderIntegrationTestCase
{
    private const CORRELATION_ID = '33333333-3333-4333-8333-333333333333';
    private const PRODUCT_ID = '00000000-0000-0000-0000-000000000401';

    private CancelOrderOperation $operation;

    protected function setUp(): void
    {
        parent::setUp();

        static::getContainer()->get(CorrelationIdProvider::class)->set(self::CORRELATION_ID);
        $this->operation = static::getContainer()->get(CancelOrderOperation::class);
    }

    public function testCancelConfirmedOrderMovesToCancellingAndStoresCompensationOutboxMessage(): void
    {
        $order = $this->persistOrderWithItem(
            status:            OrderStatus::CONFIRMED,
            customerName:      'Jane Doe',
            productId:         self::PRODUCT_ID,
            productName:       'Coffee Mug',
            productPrice:      '12.99',
            requestedQuantity: 2,
        );

        ($this->operation)($order);

        self::assertSame(OrderStatus::CANCELLING, $this->findOrder($order->getId())->getStatus());

        $outbox = $this->singleOutboxMessage();
        self::assertSame(AggregateType::ORDER->value, $outbox->getAggregateType());
        self::assertSame($order->getId(), $outbox->getAggregateId());
        self::assertSame(CompensateStockRequestedV1::class, $outbox->getEventType());
        self::assertNull($outbox->getPublishedAt());
        self::assertSame(self::CORRELATION_ID, $outbox->getPayload()['correlationId']);
        self::assertSame($order->getId(), $outbox->getPayload()['orderId']);
        self::assertSame(self::PRODUCT_ID, $outbox->getPayload()['items'][0]['productId']);
        self::assertSame(2, $outbox->getPayload()['items'][0]['quantity']);
    }

    public function testCancelPendingOrderFailsWithoutOutboxMessage(): void
    {
        $order = $this->persistOrderWithItem(
            status:            OrderStatus::PENDING,
            customerName:      'Jane Doe',
            productId:         self::PRODUCT_ID,
            productName:       'Coffee Mug',
            productPrice:      '12.99',
            requestedQuantity: 2,
        );

        try {
            ($this->operation)($order);
            self::fail('CancelOrderOperation was expected to fail.');
        } catch (InvalidOrderTransitionException $exception) {
            self::assertSame(OrderStatus::PENDING, $exception->from);
            self::assertSame(OrderStatus::CANCELLING, $exception->to);
            self::assertSame(0, $this->outboxCount());
        }

        self::assertSame(OrderStatus::PENDING, $this->findOrder($order->getId())->getStatus());
    }
}
