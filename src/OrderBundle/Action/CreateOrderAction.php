<?php

namespace App\OrderBundle\Action;

use App\OrderBundle\Exception\OrderBusinessException;
use App\OrderBundle\Operation\CreateOrderOperation;
use App\OrderBundle\Action\Dto\Transformer\Input\OrderInputTransformer;
use App\OrderBundle\Action\Dto\Transformer\Output\OrderOutputTransformer;
use App\SharedBundle\Http\ErrorResponseFactory;
use App\SharedBundle\Http\ValidationErrorResponseFactory;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[AsController]
#[Route('/api/v1/orders', name: 'order_create', methods: ['POST'])]
final class CreateOrderAction
{
    public function __construct(
        private readonly CreateOrderOperation           $createOrderOperation,
        private readonly OrderInputTransformer          $orderInputTransformer,
        private readonly OrderOutputTransformer         $orderOutputTransformer,
        private readonly SerializerInterface            $serializer,
        private readonly ValidatorInterface             $validator,
        private readonly ValidationErrorResponseFactory $validationErrorResponseFactory,
        private readonly ErrorResponseFactory           $errorResponseFactory,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $inputDto = $this->orderInputTransformer->fromRequest($request);

        $violations = $this->validator->validate($inputDto);
        if (count($violations) > 0) {
            return $this->validationErrorResponseFactory->fromViolations($violations);
        }

        try {
            $order = ($this->createOrderOperation)($inputDto);
        } catch (OrderBusinessException $e) {
            return $this->errorResponseFactory->create(
                $e->errorCode->value,
                $e->getMessage(),
                $e->httpStatus,
                $e->details ?: null,
            );
        }

        return new JsonResponse(
            $this->serializer->normalize($this->orderOutputTransformer->transform($order)),
            Response::HTTP_CREATED,
        );
    }
}
