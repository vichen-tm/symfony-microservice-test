<?php

namespace App\SharedBundle\Message\Command;

use App\SharedBundle\Dto\StockItemDto;

final readonly class CompensateStockRequestedV1
{
    /**
     * @param StockItemDto[] $items
     */
    public function __construct(
        public string $messageId,
        public string $correlationId,
        public string $orderId,
        public array $items,
    ) {}
}
