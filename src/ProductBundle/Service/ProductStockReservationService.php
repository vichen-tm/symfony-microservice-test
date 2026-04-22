<?php

namespace App\ProductBundle\Service;

use App\ProductBundle\Dto\ProductSnapshot;
use App\SharedBundle\Dto\StockItemDto;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;

final class ProductStockReservationService
{
    public function __construct(
        private readonly Connection $connection,
    ) {}

    /**
     * Reserves stock for all items inside the caller's transaction.
     *
     * @param StockItemDto[] $items
     */
    public function reserveStock(array $items): bool
    {
        $items = $this->sortByProductId($items);

        foreach ($items as $item) {
            $affectedRows = $this->connection->executeStatement(
                'UPDATE products
                 SET quantity = quantity - :requested,
                     updated_at = NOW()
                 WHERE id = :productId
                   AND quantity >= :requested',
                [
                    'requested' => $item->quantity,
                    'productId' => $item->productId,
                ],
            );

            if ($affectedRows === 0) {
                return false;
            }
        }

        return true;
    }

    /** @param StockItemDto[] $items */
    public function compensateStock(array $items): void
    {
        $items = $this->sortByProductId($items);

        foreach ($items as $item) {
            $this->connection->executeStatement(
                'UPDATE products
                 SET quantity = quantity + :quantity,
                     updated_at = NOW()
                 WHERE id = :productId',
                [
                    'quantity' => $item->quantity,
                    'productId' => $item->productId,
                ],
            );
        }
    }

    /**
     * Loads DB-fresh snapshots after raw SQL stock updates.
     *
     * @param string[] $productIds
     * @return array<string, ProductSnapshot>
     */
    public function loadUpdatedProductData(array $productIds): array
    {
        if (empty($productIds)) {
            return [];
        }

        $rows = $this->connection->fetchAllAssociative(
            'SELECT id, name, price, quantity, updated_at FROM products WHERE id IN (:ids)',
            ['ids' => $productIds],
            ['ids' => ArrayParameterType::STRING],
        );

        $result = [];
        foreach ($rows as $row) {
            $result[$row['id']] = new ProductSnapshot(
                id:        $row['id'],
                name:      $row['name'],
                price:     (string) $row['price'],
                quantity:  (int) $row['quantity'],
                updatedAt: $row['updated_at'],
            );
        }

        return $result;
    }

    /**
     * @param StockItemDto[] $items
     * @return StockItemDto[]
     */
    private function sortByProductId(array $items): array
    {
        usort($items, fn(StockItemDto $a, StockItemDto $b) => strcmp($a->productId, $b->productId));
        return $items;
    }
}
