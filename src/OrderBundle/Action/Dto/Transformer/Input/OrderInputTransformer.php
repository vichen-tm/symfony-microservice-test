<?php

namespace App\OrderBundle\Action\Dto\Transformer\Input;

use App\OrderBundle\Action\Dto\Input\OrderInputDto;
use Symfony\Component\HttpFoundation\Request;

/** Maps the nested order payload into OrderInputDto. */
final class OrderInputTransformer
{
    public function __construct(
        private readonly OrderItemInputTransformer $itemTransformer,
    ) {}

    public function fromRequest(Request $request): OrderInputDto
    {
        $data = json_decode($request->getContent(), true) ?? [];

        $dto = new OrderInputDto();
        $dto->customerName = $data['customerName'] ?? '';
        $dto->items = array_map(
            fn(array $itemData) => $this->itemTransformer->fromArray($itemData),
            $data['items'] ?? [],
        );

        return $dto;
    }
}
