<?php

namespace App\OrderBundle\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'order_items')]
class OrderItem
{
    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 36)]
    private string $id;

    #[ORM\ManyToOne(targetEntity: Order::class, inversedBy: 'items')]
    #[ORM\JoinColumn(name: 'order_id', referencedColumnName: 'id', nullable: false)]
    private Order $order;

    #[ORM\Column(type: 'string', length: 36)]
    private string $productId;

    #[ORM\Column(type: 'string', length: 255)]
    private string $productName;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $productPrice;

    #[ORM\Column(type: 'integer')]
    private int $requestedQuantity;

    public function __construct(
        Order $order,
        string $productId,
        string $productName,
        string $productPrice,
        int $requestedQuantity,
        ?string $id = null,
    ) {
        $this->id = $id ?? Uuid::v4()->toRfc4122();
        $this->order = $order;
        $this->productId = $productId;
        $this->productName = $productName;
        $this->productPrice = $productPrice;
        $this->requestedQuantity = $requestedQuantity;
    }

    public function getId(): string { return $this->id; }
    public function getOrder(): Order { return $this->order; }
    public function getProductId(): string { return $this->productId; }
    public function getProductName(): string { return $this->productName; }
    public function getProductPrice(): string { return $this->productPrice; }
    public function getRequestedQuantity(): int { return $this->requestedQuantity; }
}
