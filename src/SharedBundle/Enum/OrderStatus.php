<?php

namespace App\SharedBundle\Enum;

enum OrderStatus: string
{
    case PENDING = 'PENDING';
    case CONFIRMED = 'CONFIRMED';
    case REJECTED = 'REJECTED';
    case CANCELLING = 'CANCELLING';
    case CANCELLED = 'CANCELLED';

    /**
     * Checks whether a transition from the current status to the target is allowed.
     *
     * Valid transitions:
     * - PENDING → CONFIRMED
     * - PENDING → REJECTED
     * - CONFIRMED → CANCELLING
     * - CANCELLING → CANCELLED
     */
    public function canTransitionTo(self $target): bool
    {
        return match ($this) {
            self::PENDING => in_array($target, [self::CONFIRMED, self::REJECTED], true),
            self::CONFIRMED => $target === self::CANCELLING,
            self::CANCELLING => $target === self::CANCELLED,
            default => false,
        };
    }
}
