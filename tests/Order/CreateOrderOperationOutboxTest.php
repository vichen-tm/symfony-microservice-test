<?php

namespace App\Tests\Order;

use App\OrderBundle\Action\Dto\Input\OrderInputDto;
use App\OrderBundle\Action\Dto\Input\OrderItemInputDto;
use App\OrderBundle\Exception\OrderBusinessException;
use App\OrderBundle\Operation\CreateOrderOperation;
use App\SharedBundle\Enum\AggregateType;
use App\SharedBundle\Enum\ErrorCode;
use App\SharedBundle\Enum\OrderStatus;
use App\SharedBundle\Message\Command\ReserveStockRequestedV1;
use App\SharedBundle\Messenger\CorrelationIdProvider;
use App\Tests\Order\Support\OrderIntegrationTestCase;

final class CreateOrderOperationOutboxTest extends OrderIntegrationTestCase
{
    private const CORRELATION_ID = '22222222-2222-4222-8222-222222222222';

    private CreateOrderOperation $operation;

    protected function setUp(): void
    {
        parent::setUp();

        static::getContainer()->get(CorrelationIdProvider::class)->set(self::CORRELATION_ID);
        $this->operation = static::getContainer()->get(CreateOrderOperation::class);
    }

    public function testCreateOrderPersistsPendingOrderAndStoresReserveStockOutboxMessage(): void
    {
        $productId = '00000000-0000-0000-0000-000000000301';
        $this->insertProductProjection($productId, name: 'Coffee Mug', price: '12.99', quantity: 10);

        $order = ($this->operation)($this->orderInput('Jane Doe', [
            $this->itemInput($productId, 3),
        ]));

        $persisted = $this->findOrder($order->getId());
        self::assertSame('Jane Doe', $persisted->getCustomerName());
        self::assertSame(OrderStatus::PENDING, $persisted->getStatus());
        self::assertCount(1, $persisted->getItems());

        $item = $persisted->getItems()->first();
        self::assertNotFalse($item);
        self::assertSame($productId, $item->getProductId());
        self::assertSame('Coffee Mug', $item->getProductName());
        self::assertSame('12.99', $item->getProductPrice());
        self::assertSame(3, $item->getRequestedQuantity());

        $outbox = $this->singleOutboxMessage();
        self::assertSame(AggregateType::ORDER->value, $outbox->getAggregateType());
        self::assertSame($order->getId(), $outbox->getAggregateId());
        self::assertSame(ReserveStockRequestedV1::class, $outbox->getEventType());
        self::assertNull($outbox->getPublishedAt());
        self::assertSame(self::CORRELATION_ID, $outbox->getPayload()['correlationId']);
        self::assertSame($order->getId(), $outbox->getPayload()['orderId']);
        self::assertSame($productId, $outbox->getPayload()['items'][0]['productId']);
        self::assertSame(3, $outbox->getPayload()['items'][0]['quantity']);
    }

    public function testCreateOrderFailsWhenProductIsMissingFromProjection(): void
    {
        $this->assertCreateOrderFails(
            expectedErrorCode: ErrorCode::PRODUCT_NOT_IN_CATALOG,
            input: $this->orderInput('Jane Doe', [
                $this->itemInput('00000000-0000-0000-0000-000000000302', 1),
            ]),
        );
    }

    public function testCreateOrderFailsWhenProjectedStockIsInsufficient(): void
    {
        $productId = '00000000-0000-0000-0000-000000000303';
        $this->insertProductProjection($productId, quantity: 1);

        $this->assertCreateOrderFails(
            expectedErrorCode: ErrorCode::INSUFFICIENT_STOCK,
            input: $this->orderInput('Jane Doe', [
                $this->itemInput($productId, 2),
            ]),
        );
    }

    public function testCreateOrderFailsWhenProductIsDuplicatedInRequest(): void
    {
        $productId = '00000000-0000-0000-0000-000000000304';
        $this->insertProductProjection($productId, quantity: 10);

        $this->assertCreateOrderFails(
            expectedErrorCode: ErrorCode::DUPLICATE_PRODUCT_ITEMS,
            input: $this->orderInput('Jane Doe', [
                $this->itemInput($productId, 1),
                $this->itemInput($productId, 2),
            ]),
        );
    }

    private function assertCreateOrderFails(ErrorCode $expectedErrorCode, OrderInputDto $input): void
    {
        try {
            ($this->operation)($input);
            self::fail('CreateOrderOperation was expected to fail.');
        } catch (OrderBusinessException $exception) {
            self::assertSame($expectedErrorCode, $exception->errorCode);
            self::assertSame(0, $this->ordersCount());
            self::assertSame(0, $this->outboxCount());
        }
    }

    /** @param OrderItemInputDto[] $items */
    private function orderInput(string $customerName, array $items): OrderInputDto
    {
        $dto = new OrderInputDto();
        $dto->customerName = $customerName;
        $dto->items = $items;

        return $dto;
    }

    private function itemInput(string $productId, int $quantity): OrderItemInputDto
    {
        $dto = new OrderItemInputDto();
        $dto->productId = $productId;
        $dto->quantity = $quantity;

        return $dto;
    }
}
