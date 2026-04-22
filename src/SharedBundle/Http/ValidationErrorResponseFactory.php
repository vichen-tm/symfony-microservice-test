<?php

namespace App\SharedBundle\Http;

use App\SharedBundle\Enum\ErrorCode;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Validator\ConstraintViolationListInterface;

final class ValidationErrorResponseFactory
{
    public function __construct(
        private readonly ErrorResponseFactory $errorResponseFactory,
    ) {}

    public function fromViolations(ConstraintViolationListInterface $violations): JsonResponse
    {
        $details = [];
        foreach ($violations as $violation) {
            $details[$violation->getPropertyPath()] = $violation->getMessage();
        }

        return $this->errorResponseFactory->create(
            ErrorCode::VALIDATION_ERROR->value,
            'Invalid input data',
            Response::HTTP_BAD_REQUEST,
            $details,
        );
    }
}
