<?php

namespace App\OrderBundle\Consumer;

use App\OrderBundle\Query\OrderFinder;
use App\SharedBundle\Enum\OrderStatus;
use App\SharedBundle\Message\Event\StockCompensatedV1;
use App\SharedBundle\Messenger\IdempotencyGuard;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class StockCompensatedConsumer
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly IdempotencyGuard       $idempotencyGuard,
        private readonly OrderFinder            $orderFinder,
    ) {}

    public function __invoke(StockCompensatedV1 $message): void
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

            if ($order->getStatus() !== OrderStatus::CANCELLING) {
                $this->em->commit();
                return;
            }

            $order->completeCancellation();
            $this->em->flush();
            $this->em->commit();
        } catch (\Throwable $e) {
            $this->em->rollback();
            throw $e;
        }
    }
}
