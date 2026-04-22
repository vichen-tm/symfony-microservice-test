<?php

declare(strict_types=1);

namespace App\Tests\Order;

use App\OrderBundle\Command\OutboxPublishCommand;
use App\OrderBundle\Service\OutboxService;
use App\SharedBundle\Dto\StockItemDto;
use App\SharedBundle\Enum\AggregateType;
use App\SharedBundle\Message\Command\ReserveStockRequestedV1;
use App\Tests\Order\Support\OrderIntegrationTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;

final class OutboxPublishCommandTest extends OrderIntegrationTestCase
{
    private const CORRELATION_ID = '21212121-2121-4121-8121-212121212121';
    private const ORDER_ID = '22222222-2222-4222-8222-222222222222';
    private const PRODUCT_ID = '23232323-2323-4323-8323-232323232323';

    private OutboxService $outboxService;
    private InMemoryTransport $transport;

    protected function setUp(): void
    {
        parent::setUp();

        $this->outboxService = static::getContainer()->get(OutboxService::class);
        $this->transport = static::getContainer()->get('messenger.transport.stock_commands');
        $this->transport->reset();
    }

    public function testPublishesReserveStockCommandAndMarksOutboxMessagePublished(): void
    {
        $this->storeReserveStockRequestedOutbox();

        $tester = new CommandTester(static::getContainer()->get(OutboxPublishCommand::class));
        $tester->execute(['--limit' => 10]);

        self::assertStringContainsString('Published 1 messages', $tester->getDisplay());
        self::assertSame(1, $this->publishedOutboxCount());
        self::assertSame(0, $this->unpublishedOutboxCount());
        $sent = $this->transport->getSent();
        self::assertCount(1, $sent);

        $message = $sent[0]->getMessage();
        self::assertInstanceOf(ReserveStockRequestedV1::class, $message);
        self::assertSame(self::ORDER_ID, $message->orderId);
        self::assertSame(self::PRODUCT_ID, $message->items[0]->productId);
        self::assertSame(2, $message->items[0]->quantity);
    }

    private function storeReserveStockRequestedOutbox(): void
    {
        $message = new ReserveStockRequestedV1(
            messageId: '24242424-2424-4424-8424-242424242424',
            correlationId: self::CORRELATION_ID,
            orderId: self::ORDER_ID,
            items: [new StockItemDto(self::PRODUCT_ID, 2)],
        );

        $this->outboxService->store(
            aggregateType: AggregateType::ORDER->value,
            aggregateId: self::ORDER_ID,
            eventType: ReserveStockRequestedV1::class,
            message: $message,
        );
        $this->em->flush();
    }
}
