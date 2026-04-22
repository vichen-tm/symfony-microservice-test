<?php

namespace App\ProductBundle\Action;

use App\ProductBundle\Query\ProductFinder;
use App\ProductBundle\Action\Dto\Transformer\Output\ProductOutputTransformer;
use App\SharedBundle\Enum\ErrorCode;
use App\SharedBundle\Http\ErrorResponseFactory;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;

#[AsController]
#[Route('/api/v1/products/{id}', name: 'product_show', methods: ['GET'])]
final class ShowProductAction
{
    public function __construct(
        private readonly ProductFinder            $productFinder,
        private readonly ProductOutputTransformer $productOutputTransformer,
        private readonly SerializerInterface      $serializer,
        private readonly ErrorResponseFactory     $errorResponseFactory,
    ) {}

    public function __invoke(string $id): JsonResponse
    {
        $product = $this->productFinder->findById($id);

        if ($product === null) {
            return $this->errorResponseFactory->create(
                ErrorCode::PRODUCT_NOT_FOUND->value,
                "Product {$id} not found",
                Response::HTTP_NOT_FOUND,
            );
        }

        return new JsonResponse(
            $this->serializer->normalize($this->productOutputTransformer->transform($product)),
            Response::HTTP_OK,
        );
    }
}
