<?php

namespace App\ProductBundle\Action;

use App\ProductBundle\Action\Dto\Transformer\Input\UpdateProductInputTransformer;
use App\ProductBundle\Action\Dto\Transformer\Output\ProductOutputTransformer;
use App\ProductBundle\Operation\UpdateProductOperation;
use App\ProductBundle\Query\ProductFinder;
use App\SharedBundle\Enum\ErrorCode;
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
#[Route('/api/v1/products/{id}', name: 'product_update', methods: ['PUT'])]
final class UpdateProductAction
{
    public function __construct(
        private readonly UpdateProductOperation         $updateProductOperation,
        private readonly ProductFinder                  $productFinder,
        private readonly ProductOutputTransformer       $productOutputTransformer,
        private readonly UpdateProductInputTransformer  $inputTransformer,
        private readonly SerializerInterface            $serializer,
        private readonly ValidatorInterface             $validator,
        private readonly ValidationErrorResponseFactory $validationErrorResponseFactory,
        private readonly ErrorResponseFactory           $errorResponseFactory,
    ) {}

    public function __invoke(string $id, Request $request): JsonResponse
    {
        $dto = $this->inputTransformer->fromRequest($request);

        $violations = $this->validator->validate($dto);
        if (count($violations) > 0) {
            return $this->validationErrorResponseFactory->fromViolations($violations);
        }

        $product = $this->productFinder->findById($id);

        if ($product === null) {
            return $this->errorResponseFactory->create(
                ErrorCode::PRODUCT_NOT_FOUND->value,
                "Product {$id} not found",
                Response::HTTP_NOT_FOUND,
            );
        }

        $this->inputTransformer->applyToProduct($dto, $product);

        $product = ($this->updateProductOperation)($product);

        return new JsonResponse(
            $this->serializer->normalize($this->productOutputTransformer->transform($product)),
            Response::HTTP_OK,
        );
    }
}
