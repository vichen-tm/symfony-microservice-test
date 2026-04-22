<?php

namespace App\SharedBundle\Dto;

/**
 * Internal query result returned by Finder services.
 * Carries raw domain entities — no HTTP concerns, no toArray().
 *
 * The calling Action is responsible for:
 *   1. Transforming items into output DTOs
 *   2. Wrapping into PaginatedResponse for the HTTP layer
 *
 * @template T of object
 */
final readonly class PageResult
{
    /**
     * @param T[] $items Domain entities (not yet transformed)
     */
    public function __construct(
        public array   $items,
        public ?string $nextCursor,
        public int     $limit,
    ) {}
}
