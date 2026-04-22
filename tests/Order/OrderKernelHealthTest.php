<?php

namespace App\Tests\Order;

use App\OrderBundle\Operation\CreateOrderOperation;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class OrderKernelHealthTest extends KernelTestCase
{
    public function testOrderKernelBootsWithDatabaseConnection(): void
    {
        self::bootKernel();

        $container = static::getContainer();

        self::assertSame('order', $_SERVER['APP_SERVICE'] ?? $_ENV['APP_SERVICE'] ?? null);
        self::assertTrue($container->has(CreateOrderOperation::class));
        self::assertSame(1, (int) $container->get(Connection::class)->fetchOne('SELECT 1'));
    }
}
