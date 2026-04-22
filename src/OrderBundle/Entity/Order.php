<?php

namespace App\OrderBundle\Entity;

use App\OrderBundle\Repository\OrderRepository;
use App\SharedBundle\Enum\OrderStatus;
use App\OrderBundle\Exception\InvalidOrderTransitionException;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: OrderRepository::class)]
#[ORM\Table(name: 'orders')]
class Order
{
    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 36)]
    private string $id;

    #[ORM\Column(type: 'string', length: 255)]
    private string $customerName;

    #[ORM\Column(type: 'string', length: 20, options: ['default' => 'PENDING'])]
    private string $status;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $rejectReason = null;

    #[ORM\Column(type: 'datetimetz_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetimetz_immutable')]
    private \DateTimeImmutable $updatedAt;

    /** @var Collection<int, OrderItem> */
    #[ORM\OneToMany(targetEntity: OrderItem::class, mappedBy: 'order', cascade: ['persist'])]
    private Collection $items;

    public function __construct(string $customerName, ?string $id = null)
    {
        $this->id = $id ?? Uuid::v4()->toRfc4122();
        $this->customerName = $customerName;
        $this->status = OrderStatus::PENDING->value;
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
        $this->items = new ArrayCollection();
    }

    public function confirm(): void
    {
        $this->transitionTo(OrderStatus::CONFIRMED);
    }

    public function reject(string $reason): void
    {
        $this->transitionTo(OrderStatus::REJECTED);
        $this->rejectReason = $reason;
    }

    public function startCancellation(): void
    {
        $this->transitionTo(OrderStatus::CANCELLING);
    }

    public function completeCancellation(): void
    {
        $this->transitionTo(OrderStatus::CANCELLED);
    }

    public function addItem(OrderItem $item): void
    {
        $this->items->add($item);
    }

    public function getId(): string { return $this->id; }
    public function getCustomerName(): string { return $this->customerName; }
    public function getStatus(): OrderStatus { return OrderStatus::from($this->status); }
    public function getStatusValue(): string { return $this->status; }
    public function getRejectReason(): ?string { return $this->rejectReason; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): \DateTimeImmutable { return $this->updatedAt; }

    /** @return Collection<int, OrderItem> */
    public function getItems(): Collection { return $this->items; }

    private function transitionTo(OrderStatus $target): void
    {
        $current = OrderStatus::from($this->status);
        if (!$current->canTransitionTo($target)) {
            throw new InvalidOrderTransitionException($current, $target);
        }
        $this->status = $target->value;
        $this->updatedAt = new \DateTimeImmutable();
    }
}
