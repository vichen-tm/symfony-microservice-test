<?php

namespace App\SharedBundle\Outbox;

interface OutboxReaderInterface
{
    /**
     * Returns unpublished outbox messages ordered by createdAt ASC.
     * Each bundle provides its own implementation targeting its own outbox table.
     *
     * @return object[] Bundle-specific OutboxMessage entities
     */
    public function findUnpublished(int $limit): array;
}
