<?php

namespace App\OrderBundle\Exception;

use App\SharedBundle\Enum\OrderStatus;

class InvalidOrderTransitionException extends \DomainException
{
    public function __construct(
        public readonly OrderStatus $from,
        public readonly OrderStatus $to,
    ) {
        parent::__construct(
            sprintf('Invalid order status transition: %s → %s', $from->value, $to->value),
        );
    }
}
