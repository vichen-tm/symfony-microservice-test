<?php

namespace App\SharedBundle\Message\Event;

final readonly class ProductUpsertedV1
{
    public function __construct(
        public string $messageId,
        public string $correlationId,
        public string $productId,
        public string $name,
        public string $price,      // decimal as string, e.g. "12.99"
        public int $quantity,
        public string $updatedAt,  // ISO 8601
    ) {}
}
