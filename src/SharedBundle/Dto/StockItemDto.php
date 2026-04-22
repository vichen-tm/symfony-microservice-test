<?php

namespace App\SharedBundle\Dto;

final readonly class StockItemDto
{
    public function __construct(
        public string $productId,
        public int $quantity,
    ) {}
}
