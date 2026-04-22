<?php

namespace App\OrderBundle\Action\Dto\Transformer\Input;

use App\OrderBundle\Action\Dto\Input\OrderItemInputDto;

final class OrderItemInputTransformer
{
    public function fromArray(array $data): OrderItemInputDto
    {
        $item            = new OrderItemInputDto();
        $item->productId = $data['productId'] ?? '';
        $item->quantity  = $data['quantity']  ?? 0;

        return $item;
    }
}
