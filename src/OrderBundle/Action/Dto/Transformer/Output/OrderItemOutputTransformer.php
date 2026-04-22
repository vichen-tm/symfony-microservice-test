<?php

namespace App\OrderBundle\Action\Dto\Transformer\Output;

use App\OrderBundle\Action\Dto\Output\OrderItemOutputDto;
use App\OrderBundle\Entity\OrderItem;

final class OrderItemOutputTransformer
{
    public function transform(OrderItem $item): OrderItemOutputDto
    {
        return new OrderItemOutputDto(
            productId:    $item->getProductId(),
            productName:  $item->getProductName(),
            productPrice: $item->getProductPrice(),
            quantity:     $item->getRequestedQuantity(),
        );
    }
}
