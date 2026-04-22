<?php

namespace App\ProductBundle\Dto;

/** Fresh product snapshot loaded after a stock update. */
final readonly class ProductSnapshot
{
    public function __construct(
        public string $id,
        public string $name,
        public string $price,
        public int    $quantity,
        public string $updatedAt,
    ) {}
}
