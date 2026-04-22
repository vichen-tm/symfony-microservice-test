<?php

namespace App\Tests\Product;

use App\ProductBundle\Operation\CreateProductOperation;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ProductKernelHealthTest extends KernelTestCase
{
    public function testProductKernelBootsWithDatabaseConnection(): void
    {
        self::bootKernel();

        $container = static::getContainer();

        self::assertSame('product', $_SERVER['APP_SERVICE'] ?? $_ENV['APP_SERVICE'] ?? null);
        self::assertTrue($container->has(CreateProductOperation::class));
        self::assertSame(1, (int) $container->get(Connection::class)->fetchOne('SELECT 1'));
    }
}
