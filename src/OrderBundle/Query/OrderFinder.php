<?php

namespace App\OrderBundle\Query;

use App\OrderBundle\Entity\Order;
use App\SharedBundle\Dto\PageResult;
use App\SharedBundle\Enum\OrderStatus;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Application query service for Order reads.
 *
 * All read paths (controllers, console commands, consumers) go through this class.
 * DQL lives here — not in the Doctrine repository — so the repository stays a thin
 * infrastructure adapter.
 *
 * NOTE (prod): in a larger project this Finder would be split into individual
 * Query classes per use case (FindOrdersByCursorQuery, FindPendingOrdersQuery, etc.)
 * or replaced by a read-model / CQRS stack (API Platform filters, separate read DB,
 * Elasticsearch for listings). One facade is intentional here for compactness.
 */
class OrderFinder
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {}

    public function findById(string $id): ?Order
    {
        return $this->em->find(Order::class, $id);
    }

    /**
     * Cursor-based pagination with eager-loaded items (avoids N+1).
     * Two-step query: first fetch IDs (setMaxResults works correctly without join),
     * then load entities with items by those IDs.
     *
     * @return PageResult<Order>
     */
    public function findAllPaginated(?string $cursor, int $limit): PageResult
    {
        // NOTE (prod): limit bounds should come from bundle config or a dedicated
        // PaginationConfig value object rather than being hardcoded here.
        $limit = min(max($limit, 1), 100);

        $idQb = $this->em->createQueryBuilder()
            ->select('o.id')
            ->from(Order::class, 'o')
            ->orderBy('o.id', 'ASC')
            ->setMaxResults($limit + 1);

        if ($cursor !== null) {
            $idQb->where('o.id > :cursor')
                 ->setParameter('cursor', $cursor);
        }

        $ids = array_column($idQb->getQuery()->getArrayResult(), 'id');

        if (empty($ids)) {
            return new PageResult(items: [], nextCursor: null, limit: $limit);
        }

        $orders = $this->em->createQueryBuilder()
            ->select('o', 'i')
            ->from(Order::class, 'o')
            ->leftJoin('o.items', 'i')
            ->where('o.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->orderBy('o.id', 'ASC')
            ->getQuery()
            ->getResult();

        [$items, $nextCursor] = $this->paginateItems($orders, $limit);

        return new PageResult(items: $items, nextCursor: $nextCursor, limit: $limit);
    }

    /**
     * Trims the "peek-ahead" item and returns [items, nextCursor].
     * The query fetches limit+1 rows; if we got them all there is a next page.
     *
     * @return array{0: object[], 1: string|null}
     */
    private function paginateItems(array $items, int $limit): array
    {
        if (count($items) <= $limit) {
            return [$items, null];
        }

        array_pop($items);
        $nextCursor = end($items)->getId();

        return [$items, $nextCursor];
    }
}
