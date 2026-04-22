<?php

namespace App\ProductBundle\Action\Dto\Transformer\Output;

use App\ProductBundle\Action\Dto\Output\ProductOutputDto;
use App\ProductBundle\Entity\Product;

final class ProductOutputTransformer
{
    public function transform(Product $product): ProductOutputDto
    {
        return new ProductOutputDto(
            id:        $product->getId(),
            name:      $product->getName(),
            price:     $product->getPrice(),
            quantity:  $product->getQuantity(),
            createdAt: $product->getCreatedAt()->format(\DateTimeInterface::ATOM),
            updatedAt: $product->getUpdatedAt()->format(\DateTimeInterface::ATOM),
        );
    }
}
