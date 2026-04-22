<?php

namespace App\SharedBundle\EventListener;

use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\Event\WorkerMessageFailedEvent;

#[AsEventListener(event: WorkerMessageFailedEvent::class, priority: -200)]
final class FailedMessengerMessageLogger
{
    public function __construct(
        private readonly LoggerInterface $logger,
    ) {}

    public function __invoke(WorkerMessageFailedEvent $event): void
    {
        if ($event->willRetry()) {
            return;
        }

        $message = $event->getEnvelope()->getMessage();
        $throwable = $event->getThrowable();

        $this->logger->error('Messenger message moved to failed transport.', [
            'event' => 'messenger.message_failed',
            'receiver' => $event->getReceiverName(),
            'message_class' => $message::class,
            'correlation_id' => $this->readProperty($message, 'correlationId'),
            'exception_class' => $throwable::class,
            'exception_message' => $throwable->getMessage(),
            'exception_file' => $throwable->getFile(),
            'exception_line' => $throwable->getLine(),
        ]);
    }

    private function readProperty(object $message, string $property): ?string
    {
        if (!property_exists($message, $property)) {
            return null;
        }

        $value = $message->{$property};

        return is_scalar($value) ? (string) $value : null;
    }
}
