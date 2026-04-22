<?php

namespace App\ProductBundle\Command;

use App\ProductBundle\Query\ProductOutboxReader;
use App\SharedBundle\Outbox\AbstractOutboxPublishCommand;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Serializer\SerializerInterface;

#[AsCommand(
    name: 'app:product:outbox:publish',
    description: 'Publish unpublished outbox messages for Product Service',
)]
class OutboxPublishCommand extends AbstractOutboxPublishCommand
{
    public function __construct(
        ProductOutboxReader     $outboxReader,
        Connection            $connection,
        MessageBusInterface     $messageBus,
        SerializerInterface     $serializer,
    ) {
        parent::__construct($outboxReader, $connection, $messageBus, $serializer);
    }
}
