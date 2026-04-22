<?php

namespace App\OrderBundle\Action\Dto\Transformer\Output;

use App\OrderBundle\Action\Dto\Output\OrderOutputDto;
use App\OrderBundle\Entity\Order;
use App\OrderBundle\Entity\OrderItem;

final class OrderOutputTransformer
{
    public function __construct(
        private readonly OrderItemOutputTransformer $itemTransformer,
    ) {}

    public function transform(Order $order): OrderOutputDto
    {
        return new OrderOutputDto(
            orderId:      $order->getId(),
            customerName: $order->getCustomerName(),
            items:        array_map(
                fn(OrderItem $item) => $this->itemTransformer->transform($item),
                $order->getItems()->toArray(),
            ),
            status:    $order->getStatusValue(),
            createdAt: $order->getCreatedAt()->format(\DateTimeInterface::ATOM),
            updatedAt: $order->getUpdatedAt()->format(\DateTimeInterface::ATOM),
        );
    }
}
