<?php

namespace App\ProductBundle\Query;

use App\ProductBundle\Entity\Product;
use App\SharedBundle\Dto\PageResult;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Application query service for Product reads.
 *
 * All read paths for Product (controllers, console commands) go through this class.
 * DQL lives here — not in the Doctrine repository — so the repository stays a thin
 * infrastructure adapter.
 *
 * NOTE (prod): in a larger project this Finder would be split into individual
 * Query classes per use case, or replaced by a read-model / CQRS stack
 * (API Platform filters, separate read DB, Elasticsearch for listings).
 * One facade is intentional here for compactness.
 */
class ProductFinder
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {}

    public function findById(string $id): ?Product
    {
        return $this->em->find(Product::class, $id);
    }

    /**
     * Cursor-based pagination with eager-loaded items.
     * Returns a PageResult (internal DTO) — callers are responsible for
     * transforming items and wrapping into PaginatedResponse for the HTTP layer.
     *
     * @return PageResult<Product>
     */
    public function findAll(?string $cursor, int $limit): PageResult
    {
        // NOTE (prod): limit bounds should come from bundle config or a PaginationConfig value object.
        $limit = min(max($limit, 1), 100);

        $qb = $this->em->createQueryBuilder()
            ->select('p')
            ->from(Product::class, 'p')
            ->orderBy('p.id', 'ASC')
            ->setMaxResults($limit + 1);

        if ($cursor !== null) {
            $qb->where('p.id > :cursor')
               ->setParameter('cursor', $cursor);
        }

        $products = $qb->getQuery()->getResult();

        [$items, $nextCursor] = $this->paginateItems($products, $limit);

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
