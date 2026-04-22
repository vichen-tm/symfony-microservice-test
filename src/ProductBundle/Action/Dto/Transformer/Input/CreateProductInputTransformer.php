<?php

namespace App\ProductBundle\Action\Dto\Transformer\Input;

use App\ProductBundle\Action\Dto\Input\CreateProductInputDto;
use Symfony\Component\HttpFoundation\Request;

/**
 * Transforms an HTTP request body into a CreateProductInputDto.
 *
 * NOTE (prod): in a production system, replace with a dedicated Symfony
 * denormalizer or API Platform input DTO system.
 */
final class CreateProductInputTransformer
{
    public function fromRequest(Request $request): CreateProductInputDto
    {
        $data = json_decode($request->getContent(), true) ?? [];

        $dto = new CreateProductInputDto();
        $dto->name     = $data['name'] ?? '';
        $dto->price    = isset($data['price']) && is_scalar($data['price']) ? (string) $data['price'] : '';
        $dto->quantity = isset($data['quantity']) ? (int) $data['quantity'] : 0;

        return $dto;
    }
}
