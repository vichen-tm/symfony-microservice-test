<?php

namespace App\ProductBundle\Action\Dto\Input;

use Symfony\Component\Validator\Constraints as Assert;

final class UpdateProductInputDto
{
    #[Assert\NotBlank(message: 'Name is required')]
    #[Assert\Length(max: 255, maxMessage: 'Name must be at most 255 characters')]
    public string $name = '';

    #[Assert\NotBlank(message: 'Price is required')]
    #[Assert\Regex(
        pattern: '/^\d+(?:\.\d{1,2})?$/',
        message: 'Price must be a non-negative decimal string with up to 2 decimal places',
    )]
    public string $price = '';

    #[Assert\NotNull(message: 'Quantity is required')]
    #[Assert\GreaterThanOrEqual(value: 0, message: 'Quantity must be non-negative')]
    public int $quantity = 0;
}
