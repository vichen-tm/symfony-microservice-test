<?php

namespace App\OrderBundle\Action\Dto\Input;

use Symfony\Component\Validator\Constraints as Assert;

final class OrderItemInputDto
{
    #[Assert\NotBlank(message: 'Product ID is required')]
    #[Assert\Uuid(message: 'Product ID must be a valid UUID')]
    public string $productId = '';

    #[Assert\NotNull(message: 'Quantity is required')]
    #[Assert\Positive(message: 'Quantity must be positive')]
    public int $quantity = 0;
}
