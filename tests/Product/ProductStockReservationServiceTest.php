<?php

namespace App\Tests\Product;

use App\ProductBundle\Service\ProductStockReservationService;
use App\SharedBundle\Dto\StockItemDto;
use App\Tests\Product\Support\ProductIntegrationTestCase;
use Doctrine\DBAL\Exception;

final class ProductStockReservationServiceTest extends ProductIntegrationTestCase
{
    private ProductStockReservationService $stockReservationService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->stockReservationService = static::getContainer()->get(ProductStockReservationService::class);
    }

    public function testReserveStockDecreasesQuantityWhenEnoughStockExists(): void
    {
        $productId = '00000000-0000-0000-0000-000000000101';
        $this->insertProduct($productId, quantity: 10);

        $reserved = $this->stockReservationService->reserveStock([
            new StockItemDto($productId, 3),
        ]);

        self::assertTrue($reserved);
        self::assertSame(7, $this->productQuantity($productId));
    }

    public function testReserveStockReturnsFalseWhenStockIsInsufficient(): void
    {
        $productId = '00000000-0000-0000-0000-000000000102';
        $this->insertProduct($productId, quantity: 2);

        $reserved = $this->stockReservationService->reserveStock([
            new StockItemDto($productId, 3),
        ]);

        self::assertFalse($reserved);
        self::assertSame(2, $this->productQuantity($productId));
    }

    public function testReserveStockSupportsMultipleProducts(): void
    {
        $firstProductId = '00000000-0000-0000-0000-000000000103';
        $secondProductId = '00000000-0000-0000-0000-000000000104';
        $this->insertProduct($firstProductId, quantity: 10);
        $this->insertProduct($secondProductId, quantity: 20);

        $reserved = $this->stockReservationService->reserveStock([
            new StockItemDto($secondProductId, 4),
            new StockItemDto($firstProductId, 3),
        ]);

        self::assertTrue($reserved);
        self::assertSame(7, $this->productQuantity($firstProductId));
        self::assertSame(16, $this->productQuantity($secondProductId));
    }

    public function testCompensateStockIncreasesQuantity(): void
    {
        $productId = '00000000-0000-0000-0000-000000000105';
        $this->insertProduct($productId, quantity: 5);

        $this->stockReservationService->compensateStock([
            new StockItemDto($productId, 3),
        ]);

        self::assertSame(8, $this->productQuantity($productId));
    }

    public function testLoadUpdatedProductDataReturnsFreshSnapshots(): void
    {
        $productId = '00000000-0000-0000-0000-000000000106';
        $this->insertProduct($productId, name: 'Coffee Mug', price: '12.99', quantity: 10);

        $this->stockReservationService->reserveStock([
            new StockItemDto($productId, 4),
        ]);

        $snapshots = $this->stockReservationService->loadUpdatedProductData([$productId]);

        self::assertArrayHasKey($productId, $snapshots);
        self::assertSame('Coffee Mug', $snapshots[$productId]->name);
        self::assertSame('12.99', $snapshots[$productId]->price);
        self::assertSame(6, $snapshots[$productId]->quantity);
    }

    public function testDatabaseRejectsNegativeQuantity(): void
    {
        $this->expectException(Exception::class);

        $this->insertProduct(
            id: '00000000-0000-0000-0000-000000000107',
            quantity: -1,
        );
    }

    public function testDatabaseRejectsNegativePrice(): void
    {
        $this->expectException(Exception::class);

        $this->insertProduct(
            id: '00000000-0000-0000-0000-000000000108',
            price: '-1.00',
        );
    }
}
