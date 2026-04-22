<?php

namespace App\SharedBundle\Outbox;

use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Serializer\SerializerInterface;

abstract class AbstractOutboxPublishCommand extends Command
{
    public function __construct(
        private readonly OutboxReaderInterface $outboxReader,
        private readonly Connection            $connection,
        private readonly MessageBusInterface   $messageBus,
        private readonly SerializerInterface   $serializer,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Max messages to publish per run', 100);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $limit = (int) $input->getOption('limit');

        $unpublished = $this->outboxReader->findUnpublished($limit);

        $published = 0;
        foreach ($unpublished as $outboxMessage) {
            try {
                $message = $this->serializer->denormalize(
                    $outboxMessage->getPayload(),
                    $outboxMessage->getEventType(),
                );

                $this->messageBus->dispatch($message);

                // Raw DBAL — isolated from ORM state,
                // safe even if the EntityManager connection is in a bad state.
                $this->connection->executeStatement(
                    'UPDATE outbox_messages SET published_at = NOW() WHERE id = :id',
                    ['id' => $outboxMessage->getId()],
                );
                $published++;
            } catch (\Throwable $e) {
                $output->writeln(sprintf(
                    '<error>Failed to publish message %s: %s</error>',
                    $outboxMessage->getId(),
                    $e->getMessage(),
                ));
                // Do not abort — continue processing remaining messages.
            }
        }

        $output->writeln(sprintf('Published %d messages', $published));

        return Command::SUCCESS;
    }
}
