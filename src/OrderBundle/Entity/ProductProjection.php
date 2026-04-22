<?php

namespace App\OrderBundle\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: \App\OrderBundle\Repository\ProductProjectionRepository::class)]
#[ORM\Table(name: 'product_projections')]
class ProductProjection
{
    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 36)]
    private string $id;

    #[ORM\Column(type: 'string', length: 255)]
    private string $name;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $price;

    #[ORM\Column(type: 'integer')]
    private int $quantity;

    #[ORM\Column(type: 'datetimetz_immutable')]
    private \DateTimeImmutable $updatedAt;

    public function __construct(string $id)
    {
        $this->id = $id;
    }

    public function setName(string $name): void           { $this->name      = $name; }
    public function setPrice(string $price): void         { $this->price     = $price; }
    public function setQuantity(int $quantity): void      { $this->quantity  = $quantity; }
    public function setUpdatedAt(\DateTimeImmutable $updatedAt): void { $this->updatedAt = $updatedAt; }

    public function getId(): string { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getPrice(): string { return $this->price; }
    public function getQuantity(): int { return $this->quantity; }
    public function getUpdatedAt(): \DateTimeImmutable { return $this->updatedAt; }
}
