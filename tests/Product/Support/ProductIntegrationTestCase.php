<?php

namespace App\Tests\Product\Support;

use App\Tests\Support\JsonRequestTrait;
use App\Tests\Support\OutboxAssertionsTrait;
use App\ProductBundle\Entity\OutboxMessage;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class ProductIntegrationTestCase extends WebTestCase
{
    use JsonRequestTrait;
    use OutboxAssertionsTrait;
    use ProductDatabaseTrait;

    protected Connection $connection;
    protected EntityManagerInterface $em;
    protected KernelBrowser $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client     = static::createClient();
        $this->connection = static::getContainer()->get(Connection::class);
        $this->em         = static::getContainer()->get(EntityManagerInterface::class);
        $this->resetDatabase();
    }

    protected function tearDown(): void
    {
        $this->connection->close();

        parent::tearDown();
    }

    protected function entityManager(): EntityManagerInterface
    {
        return $this->em;
    }

    protected function outboxMessageClass(): string
    {
        return OutboxMessage::class;
    }
}
