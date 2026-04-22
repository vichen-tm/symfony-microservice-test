<?php

namespace App\ProductBundle\Action\Dto\Transformer\Input;

use App\ProductBundle\Action\Dto\Input\UpdateProductInputDto;
use App\ProductBundle\Entity\Product;
use Symfony\Component\HttpFoundation\Request;

/**
 * Transforms an HTTP request body into an UpdateProductInputDto
 * and applies the DTO to a Product entity.
 *
 * NOTE (prod): in a production system, replace with a dedicated Symfony
 * denormalizer or API Platform input DTO system.
 */
final class UpdateProductInputTransformer
{
    public function fromRequest(Request $request): UpdateProductInputDto
    {
        $data = json_decode($request->getContent(), true) ?? [];

        $dto = new UpdateProductInputDto();
        $dto->name     = $data['name'] ?? '';
        $dto->price    = isset($data['price']) && is_scalar($data['price']) ? (string) $data['price'] : '';
        $dto->quantity = isset($data['quantity']) ? (int) $data['quantity'] : 0;

        return $dto;
    }

    public function applyToProduct(UpdateProductInputDto $dto, Product $product): void
    {
        $product->setName($dto->name);
        $product->setPrice($dto->price);
        $product->setQuantity($dto->quantity);
    }
}
