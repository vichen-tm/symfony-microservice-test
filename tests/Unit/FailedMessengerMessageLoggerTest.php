<?php

namespace App\Tests\Unit;

use App\SharedBundle\EventListener\FailedMessengerMessageLogger;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Event\WorkerMessageFailedEvent;

final class FailedMessengerMessageLoggerTest extends TestCase
{
    public function testDoesNotLogFailuresThatWillBeRetried(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::never())->method('error');

        $event = new WorkerMessageFailedEvent(
            new Envelope(new FailedMessageWithCorrelationId('correlation-1')),
            'product_events',
            new \RuntimeException('temporary failure'),
        );
        $event->setForRetry();

        (new FailedMessengerMessageLogger($logger))($event);
    }

    public function testLogsFinalFailureWithInfrastructureContext(): void
    {
        $exception = new \RuntimeException('permanent failure');
        $message = new FailedMessageWithCorrelationId('correlation-1');

        $logger = $this->createMock(LoggerInterface::class);
        $logger
            ->expects(self::once())
            ->method('error')
            ->with(
                'Messenger message moved to failed transport.',
                self::callback(function (array $context) use ($exception, $message): bool {
                    self::assertSame('messenger.message_failed', $context['event']);
                    self::assertSame('product_events', $context['receiver']);
                    self::assertSame($message::class, $context['message_class']);
                    self::assertSame('correlation-1', $context['correlation_id']);
                    self::assertSame($exception::class, $context['exception_class']);
                    self::assertSame('permanent failure', $context['exception_message']);
                    self::assertSame($exception->getFile(), $context['exception_file']);
                    self::assertSame($exception->getLine(), $context['exception_line']);
                    self::assertArrayNotHasKey('message_id', $context);
                    self::assertArrayNotHasKey('order_id', $context);
                    self::assertArrayNotHasKey('product_id', $context);

                    return true;
                }),
            );

        $event = new WorkerMessageFailedEvent(
            new Envelope($message),
            'product_events',
            $exception,
        );

        (new FailedMessengerMessageLogger($logger))($event);
    }

    public function testLogsNullCorrelationIdWhenMessageDoesNotExposeIt(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger
            ->expects(self::once())
            ->method('error')
            ->with(
                'Messenger message moved to failed transport.',
                self::callback(function (array $context): bool {
                    self::assertArrayHasKey('correlation_id', $context);
                    self::assertNull($context['correlation_id']);

                    return true;
                }),
            );

        $event = new WorkerMessageFailedEvent(
            new Envelope(new FailedMessageWithoutCorrelationId()),
            'stock_results',
            new \RuntimeException('permanent failure'),
        );

        (new FailedMessengerMessageLogger($logger))($event);
    }
}

final readonly class FailedMessageWithCorrelationId
{
    public function __construct(
        public string $correlationId,
    ) {}
}

final readonly class FailedMessageWithoutCorrelationId
{
}
