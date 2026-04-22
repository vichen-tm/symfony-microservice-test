<?php

declare(strict_types=1);

namespace App\Tests\Product;

use App\ProductBundle\Command\OutboxPublishCommand;
use App\ProductBundle\Entity\OutboxMessage;
use App\ProductBundle\Service\OutboxService;
use App\SharedBundle\Enum\AggregateType;
use App\SharedBundle\Message\Event\ProductUpsertedV1;
use App\Tests\Product\Support\ProductIntegrationTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;

final class OutboxPublishCommandTest extends ProductIntegrationTestCase
{
    private const CORRELATION_ID = '12121212-1212-4212-8212-121212121212';

    private OutboxService $outboxService;
    private InMemoryTransport $transport;

    protected function setUp(): void
    {
        parent::setUp();

        $this->outboxService = static::getContainer()->get(OutboxService::class);
        $this->transport = static::getContainer()->get('messenger.transport.product_events');
        $this->transport->reset();
    }

    public function testPublishesUpToLimitAndMarksRowsPublished(): void
    {
        $this->storeProductUpsertedOutbox(
            messageId: '13131313-1313-4313-8313-131313131313',
            productId: '14141414-1414-4414-8414-141414141414',
        );
        $this->storeProductUpsertedOutbox(
            messageId: '15151515-1515-4515-8515-151515151515',
            productId: '16161616-1616-4616-8616-161616161616',
        );

        $tester = new CommandTester(static::getContainer()->get(OutboxPublishCommand::class));
        $tester->execute(['--limit' => 1]);

        self::assertStringContainsString('Published 1 messages', $tester->getDisplay());
        self::assertSame(1, $this->publishedOutboxCount());
        self::assertSame(1, $this->unpublishedOutboxCount());
        $sent = $this->transport->getSent();
        self::assertCount(1, $sent);
        self::assertInstanceOf(ProductUpsertedV1::class, $sent[0]->getMessage());
    }

    public function testContinuesPublishingRemainingMessagesWhenOneOutboxMessageFails(): void
    {
        $this->insertInvalidOutboxMessage('17171717-1717-4717-8717-171717171717');
        $this->storeProductUpsertedOutbox(
            messageId: '18181818-1818-4818-8818-181818181818',
            productId: '19191919-1919-4919-8919-191919191919',
        );

        $tester = new CommandTester(static::getContainer()->get(OutboxPublishCommand::class));
        $tester->execute(['--limit' => 10]);

        self::assertStringContainsString('Failed to publish message', $tester->getDisplay());
        self::assertStringContainsString('Published 1 messages', $tester->getDisplay());
        self::assertSame(1, $this->publishedOutboxCount());
        self::assertSame(1, $this->unpublishedOutboxCount());
        $sent = $this->transport->getSent();
        self::assertCount(1, $sent);
        self::assertInstanceOf(ProductUpsertedV1::class, $sent[0]->getMessage());
    }

    private function storeProductUpsertedOutbox(string $messageId, string $productId): void
    {
        $message = new ProductUpsertedV1(
            messageId: $messageId,
            correlationId: self::CORRELATION_ID,
            productId: $productId,
            name: 'Coffee Mug',
            price: '12.99',
            quantity: 5,
            updatedAt: (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM),
        );

        $this->outboxService->store(
            aggregateType: AggregateType::PRODUCT->value,
            aggregateId: $productId,
            eventType: ProductUpsertedV1::class,
            message: $message,
        );
        $this->em->flush();
    }

    private function insertInvalidOutboxMessage(string $id): void
    {
        $this->em->persist(new OutboxMessage(
            id: $id,
            aggregateType: AggregateType::PRODUCT->value,
            aggregateId: '20202020-2020-4020-8020-202020202020',
            eventType: 'App\\Tests\\Product\\MissingMessageClass',
            payload: [],
        ));
        $this->em->flush();
    }
}
