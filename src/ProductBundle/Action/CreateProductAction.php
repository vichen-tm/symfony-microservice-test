<?php

namespace App\ProductBundle\Action;

use App\ProductBundle\Action\Dto\Transformer\Input\CreateProductInputTransformer;
use App\ProductBundle\Action\Dto\Transformer\Output\ProductOutputTransformer;
use App\ProductBundle\Operation\CreateProductOperation;
use App\SharedBundle\Http\ValidationErrorResponseFactory;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[AsController]
#[Route('/api/v1/products', name: 'product_create', methods: ['POST'])]
final class CreateProductAction
{
    public function __construct(
        private readonly CreateProductOperation         $createProductOperation,
        private readonly ProductOutputTransformer       $productOutputTransformer,
        private readonly CreateProductInputTransformer  $inputTransformer,
        private readonly SerializerInterface            $serializer,
        private readonly ValidatorInterface             $validator,
        private readonly ValidationErrorResponseFactory $validationErrorResponseFactory,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $dto = $this->inputTransformer->fromRequest($request);

        $violations = $this->validator->validate($dto);
        if (count($violations) > 0) {
            return $this->validationErrorResponseFactory->fromViolations($violations);
        }

        $product = ($this->createProductOperation)($dto);

        return new JsonResponse(
            $this->serializer->normalize($this->productOutputTransformer->transform($product)),
            Response::HTTP_CREATED,
        );
    }
}
