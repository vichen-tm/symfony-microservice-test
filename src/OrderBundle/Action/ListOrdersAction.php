<?php

namespace App\OrderBundle\Action;

use App\OrderBundle\Entity\Order;
use App\OrderBundle\Query\OrderFinder;
use App\OrderBundle\Action\Dto\Transformer\Output\OrderOutputTransformer;
use App\SharedBundle\Http\PaginatedResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;

#[AsController]
#[Route('/api/v1/orders', name: 'order_list', methods: ['GET'])]
final class ListOrdersAction
{
    public function __construct(
        private readonly OrderFinder            $orderFinder,
        private readonly OrderOutputTransformer $orderOutputTransformer,
        private readonly SerializerInterface    $serializer,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $cursor = $request->query->get('cursor');
        $limit  = $request->query->getInt('limit', 20);

        $pageResult = $this->orderFinder->findAllPaginated($cursor, $limit);

        $data = array_map(
            fn(Order $order) => $this->serializer->normalize($this->orderOutputTransformer->transform($order)),
            $pageResult->items,
        );

        return new JsonResponse(
            $this->serializer->normalize(
                new PaginatedResponse($data, $pageResult->nextCursor, $pageResult->limit),
            ),
        );
    }
}
