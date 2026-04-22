<?php

namespace App\ProductBundle\Action;

use App\ProductBundle\Entity\Product;
use App\ProductBundle\Query\ProductFinder;
use App\ProductBundle\Action\Dto\Transformer\Output\ProductOutputTransformer;
use App\SharedBundle\Http\PaginatedResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;

#[AsController]
#[Route('/api/v1/products', name: 'product_list', methods: ['GET'])]
final class ListProductsAction
{
    public function __construct(
        private readonly ProductFinder            $productFinder,
        private readonly ProductOutputTransformer $productOutputTransformer,
        private readonly SerializerInterface      $serializer,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $cursor = $request->query->get('cursor');
        $limit  = $request->query->getInt('limit', 20);

        $pageResult = $this->productFinder->findAll($cursor, $limit);

        $data = array_map(
            fn(Product $product) => $this->serializer->normalize($this->productOutputTransformer->transform($product)),
            $pageResult->items,
        );

        return new JsonResponse(
            $this->serializer->normalize(
                new PaginatedResponse($data, $pageResult->nextCursor, $pageResult->limit),
            ),
        );
    }
}
