<?php

namespace App\OrderBundle\Consumer;

use App\OrderBundle\Query\OrderFinder;
use App\SharedBundle\Enum\OrderStatus;
use App\SharedBundle\Message\Event\StockReservationFailedV1;
use App\SharedBundle\Messenger\IdempotencyGuard;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class StockReservationFailedConsumer
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly IdempotencyGuard       $idempotencyGuard,
        private readonly OrderFinder            $orderFinder,
    ) {}

    public function __invoke(StockReservationFailedV1 $message): void
    {
        $this->em->beginTransaction();
        try {
            if (!$this->idempotencyGuard->acquire($message->messageId)) {
                $this->em->rollback();
                return;
            }

            $order = $this->orderFinder->findById($message->orderId);
            if ($order === null) {
                $this->em->commit();
                return;
            }

            if ($order->getStatus() !== OrderStatus::PENDING) {
                $this->em->commit();
                return;
            }

            $order->reject($message->reason);
            $this->em->flush();
            $this->em->commit();
        } catch (\Throwable $e) {
            $this->em->rollback();
            throw $e;
        }
    }
}
