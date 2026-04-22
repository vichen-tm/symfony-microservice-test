<?php

namespace App\Tests\Support;

use Doctrine\ORM\EntityManagerInterface;

trait OutboxAssertionsTrait
{
    abstract protected function entityManager(): EntityManagerInterface;

    /** @return class-string */
    abstract protected function outboxMessageClass(): string;

    protected function outboxCount(): int
    {
        return $this->countOutboxMessages();
    }

    protected function publishedOutboxCount(): int
    {
        return $this->countOutboxMessages(published: true);
    }

    protected function unpublishedOutboxCount(): int
    {
        return $this->countOutboxMessages(published: false);
    }

    protected function singleOutboxMessage(): object
    {
        $messages = $this->allOutboxMessages();
        self::assertCount(1, $messages);

        return $messages[0];
    }

    /** @return object[] */
    protected function allOutboxMessages(): array
    {
        $em = $this->entityManager();
        $em->clear();

        return $em->getRepository($this->outboxMessageClass())->findBy([], ['createdAt' => 'ASC', 'id' => 'ASC']);
    }

    /** @param object[] $messages */
    protected function findOutboxByEventType(array $messages, string $eventType): object
    {
        foreach ($messages as $message) {
            if ($message->getEventType() === $eventType) {
                return $message;
            }
        }

        self::fail(sprintf('No outbox message with event_type "%s" found.', $eventType));
    }

    private function countOutboxMessages(?bool $published = null): int
    {
        $em = $this->entityManager();
        $em->clear();

        $qb = $em->createQueryBuilder()
            ->select('COUNT(o.id)')
            ->from($this->outboxMessageClass(), 'o');

        if ($published === true) {
            $qb->where('o.publishedAt IS NOT NULL');
        }

        if ($published === false) {
            $qb->where('o.publishedAt IS NULL');
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }
}
