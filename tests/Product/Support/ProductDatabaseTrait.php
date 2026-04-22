<?php

namespace App\Tests\Product\Support;

use App\ProductBundle\Entity\Product;

trait ProductDatabaseTrait
{
    protected function resetDatabase(): void
    {
        $this->connection->executeStatement(
            'TRUNCATE TABLE products, outbox_messages, processed_messages, messenger_messages RESTART IDENTITY CASCADE',
        );
        $this->em->clear();
    }

    protected function insertProduct(
        string $id,
        string $name = 'Test product',
        string $price = '10.00',
        int $quantity = 10,
    ): Product {
        $product = new Product($name, $price, $quantity, $id);

        $this->em->persist($product);
        $this->em->flush();

        return $product;
    }

    protected function productQuantity(string $id): int
    {
        return $this->findProduct($id)->getQuantity();
    }

    protected function findProduct(string $id): Product
    {
        $this->em->clear();

        $product = $this->em->find(Product::class, $id);
        self::assertInstanceOf(Product::class, $product);

        return $product;
    }
}
