<?php

namespace App\OrderBundle\Operation;

use App\OrderBundle\Entity\Order;
use App\OrderBundle\Exception\InvalidOrderTransitionException;
use App\OrderBundle\Service\OutboxService;
use App\SharedBundle\Dto\StockItemDto;
use App\SharedBundle\Enum\AggregateType;
use App\SharedBundle\Message\Command\CompensateStockRequestedV1;
use App\SharedBundle\Messenger\ReactiveMessageDispatcher;
use App\SharedBundle\Messenger\CorrelationIdProvider;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

class CancelOrderOperation
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly OutboxService          $outboxService,
        private readonly ReactiveMessageDispatcher $reactiveDispatcher,
        private readonly CorrelationIdProvider     $correlationIdProvider,
    ) {}

    /** @throws InvalidOrderTransitionException if the order status is not CONFIRMED */
    public function __invoke(Order $order): Order
    {
        $order->startCancellation();

        $stockItems = [];
        foreach ($order->getItems() as $item) {
            $stockItems[] = new StockItemDto($item->getProductId(), $item->getRequestedQuantity());
        }

        $message = new CompensateStockRequestedV1(
            messageId:     Uuid::v4()->toRfc4122(),
            correlationId: $this->correlationIdProvider->get(),
            orderId:       $order->getId(),
            items:         $stockItems,
        );

        $this->outboxService->store(
            aggregateType: AggregateType::ORDER->value,
            aggregateId:   $order->getId(),
            eventType:     CompensateStockRequestedV1::class,
            message:       $message,
        );
        $this->em->flush();

        $this->reactiveDispatcher->fireAndForget($message);

        return $order;
    }
}
