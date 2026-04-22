<?php

namespace App\OrderBundle\Action\Dto\Input;

use Symfony\Component\Validator\Constraints as Assert;

final class OrderInputDto
{
    #[Assert\NotBlank(message: 'Customer name is required')]
    #[Assert\Length(max: 255, maxMessage: 'Customer name must be at most 255 characters')]
    public string $customerName = '';

    /** @var OrderItemInputDto[] */
    #[Assert\NotNull(message: 'Items are required')]
    #[Assert\Count(min: 1, minMessage: 'At least one item is required')]
    #[Assert\Valid]
    public array $items = [];
}
