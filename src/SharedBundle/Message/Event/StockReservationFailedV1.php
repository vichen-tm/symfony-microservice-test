<?php

namespace App\SharedBundle\Message\Event;

final readonly class StockReservationFailedV1
{
    public function __construct(
        public string $messageId,
        public string $correlationId,
        public string $orderId,
        public string $reason,
    ) {}
}
