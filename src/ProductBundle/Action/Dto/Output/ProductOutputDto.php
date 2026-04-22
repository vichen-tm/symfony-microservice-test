<?php

namespace App\ProductBundle\Action\Dto\Output;

final readonly class ProductOutputDto
{
    public function __construct(
        public string $id,
        public string $name,
        public string $price,
        public int    $quantity,
        public string $createdAt,
        public string $updatedAt,
    ) {}
}
