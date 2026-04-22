<?php

namespace App\OrderBundle\Command;

use App\OrderBundle\Query\OrderOutboxReader;
use App\SharedBundle\Outbox\AbstractOutboxPublishCommand;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Serializer\SerializerInterface;

#[AsCommand(
    name: 'app:order:outbox:publish',
    description: 'Publish unpublished outbox messages for Order Service',
)]
class OutboxPublishCommand extends AbstractOutboxPublishCommand
{
    public function __construct(
        OrderOutboxReader       $outboxReader,
        Connection            $connection,
        MessageBusInterface     $messageBus,
        SerializerInterface     $serializer,
    ) {
        parent::__construct($outboxReader, $connection, $messageBus, $serializer);
    }
}
