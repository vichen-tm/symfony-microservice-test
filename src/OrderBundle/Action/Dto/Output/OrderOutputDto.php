<?php

namespace App\OrderBundle\Action\Dto\Output;

final readonly class OrderOutputDto
{
    /**
     * @param OrderItemOutputDto[] $items
     */
    public function __construct(
        public string $orderId,
        public string $customerName,
        public array  $items,
        public string $status,
        public string $createdAt,
        public string $updatedAt,
    ) {}
}
