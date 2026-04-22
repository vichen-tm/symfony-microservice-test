<?php

namespace App\ProductBundle\Consumer;

use App\ProductBundle\Service\OutboxService;
use App\ProductBundle\Service\ProductStockReservationService;
use App\SharedBundle\Dto\StockItemDto;
use App\SharedBundle\Enum\AggregateType;
use App\SharedBundle\Message\Command\ReserveStockRequestedV1;
use App\SharedBundle\Message\Event\ProductUpsertedV1;
use App\SharedBundle\Message\Event\StockReservationFailedV1;
use App\SharedBundle\Message\Event\StockReservedV1;
use App\SharedBundle\Messenger\ReactiveMessageDispatcher;
use App\SharedBundle\Messenger\IdempotencyGuard;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Uid\Uuid;

#[AsMessageHandler]
class ReserveStockConsumer
{
    public function __construct(
        private readonly EntityManagerInterface         $em,
        private readonly IdempotencyGuard               $idempotencyGuard,
        private readonly ProductStockReservationService $stockReservationService,
        private readonly OutboxService                  $outboxService,
        private readonly ReactiveMessageDispatcher      $reactiveDispatcher,
    ) {}

    public function __invoke(ReserveStockRequestedV1 $message): void
    {
        if ($this->tryReserveStock($message, $message->items)) {
            return;
        }

        $this->recordStockReservationFailed($message);
    }

    /**
     * Transaction 1: attempts to decrement stock.
     * Returns true if reservation succeeded and the transaction was committed.
     * Returns false if stock is insufficient (transaction rolled back).
     */
    private function tryReserveStock(ReserveStockRequestedV1 $message, array $items): bool
    {
        $successMsg = null;
        $productUpsertedMsgs = [];

        $this->em->beginTransaction();
        try {
            if (!$this->idempotencyGuard->acquire($message->messageId)) {
                $this->em->rollback();
                return true;
            }

            if (!$this->stockReservationService->reserveStock($items)) {
                $this->em->rollback();
                return false;
            }

            $successMsg = new StockReservedV1(
                messageId:     Uuid::v4()->toRfc4122(),
                correlationId: $message->correlationId,
                orderId:       $message->orderId,
            );
            $this->outboxService->store(
                aggregateType: AggregateType::PRODUCT->value,
                aggregateId:   $message->orderId,
                eventType:     StockReservedV1::class,
                message:       $successMsg,
            );
            $productUpsertedMsgs = $this->storeProductUpsertedEvents($items, $message->correlationId);
            $this->em->flush();
            $this->em->commit();
        } catch (\Throwable $e) {
            $this->em->rollback();
            throw $e;
        }

        if (!$successMsg instanceof StockReservedV1) {
            throw new \LogicException('StockReservedV1 message must be created before reactive dispatch.');
        }

        $this->dispatchReactively($successMsg, $productUpsertedMsgs);

        return true;
    }

    /**
     * Transaction 2: records the failure (insufficient stock).
     * Only runs if Transaction 1 returned false.
     */
    private function recordStockReservationFailed(ReserveStockRequestedV1 $message): void
    {
        $this->em->beginTransaction();
        try {
            if (!$this->idempotencyGuard->acquire($message->messageId)) {
                $this->em->rollback();
                return;
            }

            $failMsg = new StockReservationFailedV1(
                messageId:     Uuid::v4()->toRfc4122(),
                correlationId: $message->correlationId,
                orderId:       $message->orderId,
                reason:        'insufficient_stock',
            );
            $this->outboxService->store(
                aggregateType: AggregateType::PRODUCT->value,
                aggregateId:   $message->orderId,
                eventType:     StockReservationFailedV1::class,
                message:       $failMsg,
            );
            $this->em->flush();
            $this->em->commit();

            $this->reactiveDispatcher->fireAndForget($failMsg);
        } catch (\Throwable $e) {
            $this->em->rollback();
            throw $e;
        }
    }

    /**
     * @param StockItemDto[] $items
     * @return ProductUpsertedV1[]
     */
    private function storeProductUpsertedEvents(array $items, string $correlationId): array
    {
        $productIds = array_map(fn(StockItemDto $item) => $item->productId, $items);
        $products   = $this->stockReservationService->loadUpdatedProductData($productIds);
        $messages   = [];

        foreach ($products as $snapshot) {
            $msg = new ProductUpsertedV1(
                messageId:     Uuid::v4()->toRfc4122(),
                correlationId: $correlationId,
                productId:     $snapshot->id,
                name:          $snapshot->name,
                price:         $snapshot->price,
                quantity:      $snapshot->quantity,
                updatedAt:     $snapshot->updatedAt,
            );
            $this->outboxService->store(
                aggregateType: AggregateType::PRODUCT->value,
                aggregateId:   $snapshot->id,
                eventType:     ProductUpsertedV1::class,
                message:       $msg,
            );
            $messages[] = $msg;
        }

        return $messages;
    }

    /**
     * @param ProductUpsertedV1[] $productUpsertedMsgs
     */
    private function dispatchReactively(StockReservedV1 $successMsg, array $productUpsertedMsgs): void
    {
        $this->reactiveDispatcher->fireAndForget($successMsg);

        foreach ($productUpsertedMsgs as $msg) {
            $this->reactiveDispatcher->fireAndForget($msg);
        }
    }
}
