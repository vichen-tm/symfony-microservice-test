<?php

namespace App\ProductBundle\Operation;

use App\ProductBundle\Action\Dto\Input\CreateProductInputDto;
use App\ProductBundle\Entity\Product;
use App\ProductBundle\Service\OutboxService;
use App\SharedBundle\Enum\AggregateType;
use App\SharedBundle\Message\Event\ProductUpsertedV1;
use App\SharedBundle\Messenger\ReactiveMessageDispatcher;
use App\SharedBundle\Messenger\CorrelationIdProvider;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

class CreateProductOperation
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly OutboxService          $outboxService,
        private readonly ReactiveMessageDispatcher $reactiveDispatcher,
        private readonly CorrelationIdProvider     $correlationIdProvider,
    ) {}

    public function __invoke(CreateProductInputDto $dto): Product
    {
        $product = new Product(
            name: $dto->name,
            price: $dto->price,
            quantity: $dto->quantity,
        );

        $message = new ProductUpsertedV1(
            messageId:     Uuid::v4()->toRfc4122(),
            correlationId: $this->correlationIdProvider->get(),
            productId:     $product->getId(),
            name:          $product->getName(),
            price:         $product->getPrice(),
            quantity:      $product->getQuantity(),
            updatedAt:     $product->getUpdatedAt()->format(\DateTimeInterface::ATOM),
        );

        $this->em->persist($product);
        $this->outboxService->store(
            aggregateType: AggregateType::PRODUCT->value,
            aggregateId:   $product->getId(),
            eventType:     ProductUpsertedV1::class,
            message:       $message,
        );
        $this->em->flush();

        $this->reactiveDispatcher->fireAndForget($message);

        return $product;
    }
}
