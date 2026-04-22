<?php

namespace App\OrderBundle\Action\Dto\Output;

final readonly class OrderItemOutputDto
{
    public function __construct(
        public string $productId,
        public string $productName,
        public string $productPrice,
        public int    $quantity,
    ) {}
}
