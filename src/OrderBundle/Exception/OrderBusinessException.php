<?php

namespace App\OrderBundle\Exception;

use App\SharedBundle\Enum\ErrorCode;

/**
 * Thrown by application handlers when a domain business rule is violated.
 * Carries enough information for the Action layer to build a JSON error response
 * without leaking HTTP concerns into the handler.
 */
final class OrderBusinessException extends \DomainException
{
    /**
     * @param array<string, mixed> $details Optional structured details (e.g. field-level info)
     */
    public function __construct(
        public readonly ErrorCode $errorCode,
        string                    $message,
        public readonly int       $httpStatus,
        public readonly array     $details = [],
    ) {
        parent::__construct($message);
    }
}
