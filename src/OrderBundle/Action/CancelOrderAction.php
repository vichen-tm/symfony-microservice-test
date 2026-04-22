<?php

namespace App\OrderBundle\Action;

use App\OrderBundle\Action\Dto\Transformer\Output\OrderOutputTransformer;
use App\OrderBundle\Exception\InvalidOrderTransitionException;
use App\OrderBundle\Operation\CancelOrderOperation;
use App\OrderBundle\Query\OrderFinder;
use App\SharedBundle\Enum\ErrorCode;
use App\SharedBundle\Http\ErrorResponseFactory;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;

#[AsController]
#[Route('/api/v1/orders/{id}/cancel', name: 'order_cancel', methods: ['POST'])]
final class CancelOrderAction
{
    public function __construct(
        private readonly CancelOrderOperation   $cancelOrderOperation,
        private readonly OrderFinder            $orderFinder,
        private readonly OrderOutputTransformer $orderOutputTransformer,
        private readonly SerializerInterface    $serializer,
        private readonly ErrorResponseFactory   $errorResponseFactory,
    ) {}

    public function __invoke(string $id): JsonResponse
    {
        $order = $this->orderFinder->findById($id);

        if ($order === null) {
            return $this->errorResponseFactory->create(
                ErrorCode::ORDER_NOT_FOUND->value,
                "Order {$id} not found",
                Response::HTTP_NOT_FOUND,
            );
        }

        try {
            $order = ($this->cancelOrderOperation)($order);
        } catch (InvalidOrderTransitionException $e) {
            return $this->errorResponseFactory->create(
                ErrorCode::INVALID_ORDER_STATUS->value,
                $e->getMessage(),
                Response::HTTP_CONFLICT,
                ['currentStatus' => $e->from->value, 'attemptedTransition' => $e->to->value],
            );
        }

        return new JsonResponse(
            $this->serializer->normalize($this->orderOutputTransformer->transform($order)),
            Response::HTTP_OK,
        );
    }
}
