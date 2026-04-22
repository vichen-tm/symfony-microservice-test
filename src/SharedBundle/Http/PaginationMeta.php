<?php

namespace App\SharedBundle\Http;

/**
 * Pagination metadata nested inside PaginatedResponse.
 * Exists as a separate DTO so the Symfony Serializer produces the correct
 * nested JSON structure without a custom normalizer:
 *
 *   { "data": [...], "pagination": { "nextCursor": "...", "limit": 20 } }
 */
final readonly class PaginationMeta
{
    public function __construct(
        public ?string $nextCursor,
        public int     $limit,
    ) {}
}
