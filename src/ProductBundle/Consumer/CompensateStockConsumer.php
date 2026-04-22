<?php

namespace App\ProductBundle\Consumer;

use App\ProductBundle\Service\OutboxService;
use App\ProductBundle\Service\ProductStockReservationService;
use App\SharedBundle\Dto\StockItemDto;
use App\SharedBundle\Enum\AggregateType;
use App\SharedBundle\Message\Command\CompensateStockRequestedV1;
use App\SharedBundle\Message\Event\ProductUpsertedV1;
use App\SharedBundle\Message\Event\StockCompensatedV1;
use App\SharedBundle\Messenger\ReactiveMessageDispatcher;
use App\SharedBundle\Messenger\IdempotencyGuard;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Uid\Uuid;

#[AsMessageHandler]
class CompensateStockConsumer
{
    public function __construct(
        private readonly EntityManagerInterface         $em,
        private readonly IdempotencyGuard               $idempotencyGuard,
        private readonly ProductStockReservationService $stockReservationService,
        private readonly OutboxService                  $outboxService,
        private readonly ReactiveMessageDispatcher      $reactiveDispatcher,
    ) {}

    public function __invoke(CompensateStockRequestedV1 $message): void
    {
        $compensatedMsg = $this->buildCompensatedMessage($message);
        $upsertedMsgs   = [];

        $this->em->beginTransaction();
        try {
            if (!$this->idempotencyGuard->acquire($message->messageId)) {
                $this->em->rollback();
                return;
            }

            $this->stockReservationService->compensateStock($message->items);

            $this->outboxService->store(
                aggregateType: AggregateType::PRODUCT->value,
                aggregateId:   $message->orderId,
                eventType:     StockCompensatedV1::class,
                message:       $compensatedMsg,
            );

            $upsertedMsgs = $this->storeProductUpsertedEvents($message->items, $message->correlationId);

            $this->em->flush();
            $this->em->commit();
        } catch (\Throwable $e) {
            $this->em->rollback();
            throw $e;
        }

        $this->dispatchReactively($compensatedMsg, $upsertedMsgs);
    }

    private function buildCompensatedMessage(CompensateStockRequestedV1 $message): StockCompensatedV1
    {
        return new StockCompensatedV1(
            messageId:     Uuid::v4()->toRfc4122(),
            correlationId: $message->correlationId,
            orderId:       $message->orderId,
        );
    }

    /**
     * Stores ProductUpsertedV1 outbox entries for every compensated product.
     *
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

    private function dispatchReactively(StockCompensatedV1 $compensatedMsg, array $upsertedMsgs): void
    {
        $this->reactiveDispatcher->fireAndForget($compensatedMsg);
        foreach ($upsertedMsgs as $msg) {
            $this->reactiveDispatcher->fireAndForget($msg);
        }
    }
}
