<?php

namespace App\SharedBundle\Messenger;

use Doctrine\DBAL\Connection;

/**
 * Deduplicates messages via processed_messages.
 *
 * Call acquire() inside the handler transaction.
 */
final class IdempotencyGuard
{
    public function __construct(
        private readonly Connection $connection,
    ) {}

    /**
     * Returns true on first processing attempt, false for duplicates.
     *
     * Must run inside an active transaction.
     */
    public function acquire(string $messageId): bool
    {
        return $this->connection->executeStatement(
            'INSERT INTO processed_messages (message_id, processed_at)
             VALUES (:messageId, NOW())
             ON CONFLICT (message_id) DO NOTHING',
            ['messageId' => $messageId],
        ) > 0;
    }
}
