<?php

namespace App\OrderBundle\Operation;

use App\OrderBundle\Action\Dto\Input\OrderInputDto;
use App\OrderBundle\Action\Dto\Input\OrderItemInputDto;
use App\OrderBundle\Entity\Order;
use App\OrderBundle\Entity\OrderItem;
use App\OrderBundle\Entity\ProductProjection;
use App\OrderBundle\Exception\OrderBusinessException;
use App\OrderBundle\Query\ProductProjectionFinder;
use App\OrderBundle\Service\OutboxService;
use App\SharedBundle\Dto\StockItemDto;
use App\SharedBundle\Enum\AggregateType;
use App\SharedBundle\Enum\ErrorCode;
use App\SharedBundle\Message\Command\ReserveStockRequestedV1;
use App\SharedBundle\Messenger\CorrelationIdProvider;
use App\SharedBundle\Messenger\ReactiveMessageDispatcher;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

class CreateOrderOperation
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ProductProjectionFinder $productProjectionFinder,
        private readonly OutboxService $outboxService,
        private readonly ReactiveMessageDispatcher $reactiveDispatcher,
        private readonly CorrelationIdProvider $correlationIdProvider,
    ) {
    }

    /** @throws OrderBusinessException */
    public function __invoke(OrderInputDto $dto): Order
    {
        $productIds = $this->extractProductIds($dto);
        $this->validateNoDuplicateProducts($productIds);
        $projections = $this->loadProjections($productIds);
        $this->validateAllProductsInCatalog($productIds, $projections);
        $this->validateSufficientStock($dto->items, $projections);
        $order = $this->buildOrder($dto, $projections);
        $message = $this->persistOrderWithOutboxMessage($order, $dto);
        $this->dispatchReactively($message);

        return $order;
    }

    /** @return string[] */
    private function extractProductIds(OrderInputDto $dto): array
    {
        return array_map(fn(OrderItemInputDto $item) => $item->productId, $dto->items);
    }

    private function validateNoDuplicateProducts(array $productIds): void
    {
        $counts = array_count_values($productIds);
        $duplicates = array_keys(array_filter($counts, fn(int $c) => $c > 1));

        if (!empty($duplicates)) {
            throw new OrderBusinessException(
                errorCode: ErrorCode::DUPLICATE_PRODUCT_ITEMS,
                message: 'Duplicate productId in items',
                httpStatus: 422,
                details: ['duplicates' => $duplicates],
            );
        }
    }

    /**
     * @return array<string, ProductProjection> indexed by productId
     */
    private function loadProjections(array $productIds): array
    {
        $projections = $this->productProjectionFinder->findByIds($productIds);
        $indexed = [];
        foreach ($projections as $projection) {
            $indexed[$projection->getId()] = $projection;
        }

        return $indexed;
    }

    private function validateAllProductsInCatalog(array $productIds, array $projections): void
    {
        foreach ($productIds as $productId) {
            if (!isset($projections[$productId])) {
                throw new OrderBusinessException(
                    errorCode: ErrorCode::PRODUCT_NOT_IN_CATALOG,
                    message: "Product {$productId} not found in catalog",
                    httpStatus: 422,
                );
            }
        }
    }

    /**
     * @param OrderItemInputDto[] $items
     * @param array<string, ProductProjection> $projections
     */
    private function validateSufficientStock(array $items, array $projections): void
    {
        foreach ($items as $item) {
            $projection = $projections[$item->productId];
            if ($projection->getQuantity() < $item->quantity) {
                throw new OrderBusinessException(
                    errorCode: ErrorCode::INSUFFICIENT_STOCK,
                    message: "Insufficient stock for product {$item->productId}",
                    httpStatus: 422,
                    details: [
                        'productId' => $item->productId,
                        'available' => $projection->getQuantity(),
                        'requested' => $item->quantity,
                    ],
                );
            }
        }
    }

    /** @param array<string, ProductProjection> $projections */
    private function buildOrder(OrderInputDto $dto, array $projections): Order
    {
        $order = new Order($dto->customerName);

        foreach ($dto->items as $item) {
            $projection = $projections[$item->productId];
            $order->addItem(new OrderItem(
                order: $order,
                productId: $item->productId,
                productName: $projection->getName(),
                productPrice: $projection->getPrice(),
                requestedQuantity: $item->quantity,
            ));
        }

        return $order;
    }

    private function persistOrderWithOutboxMessage(Order $order, OrderInputDto $dto): ReserveStockRequestedV1
    {
        $stockItems = array_map(
            fn(OrderItemInputDto $item) => new StockItemDto($item->productId, $item->quantity),
            $dto->items,
        );

        $message = new ReserveStockRequestedV1(
            messageId: Uuid::v4()->toRfc4122(),
            correlationId: $this->correlationIdProvider->get(),
            orderId: $order->getId(),
            items: $stockItems,
        );

        $this->em->persist($order);
        $this->outboxService->store(
            aggregateType: AggregateType::ORDER->value,
            aggregateId: $order->getId(),
            eventType: ReserveStockRequestedV1::class,
            message: $message,
        );
        $this->em->flush();

        return $message;
    }

    private function dispatchReactively(ReserveStockRequestedV1 $message): void
    {
        $this->reactiveDispatcher->fireAndForget($message);
    }
}
