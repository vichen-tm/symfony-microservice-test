<?php

namespace App\SharedBundle\Http;

/**
 * HTTP response wrapper for cursor-paginated lists.
 *
 * Serialized via Symfony Serializer (normalize) — the nested PaginationMeta DTO
 * ensures the serializer produces:
 *   { "data": [...], "pagination": { "nextCursor": "...", "limit": 20 } }
 *
 * NOTE (prod): in a real project this would be replaced by a dedicated
 * PaginatedResponseFactory (or API Platform / league/fractal) that handles
 * envelope structure, content-type negotiation, and HATEOAS link headers.
 * A factory also removes the responsibility of building the response from
 * individual Action classes.
 */
final readonly class PaginatedResponse
{
    public PaginationMeta $pagination;

    /**
     * @param array<mixed> $data Already-transformed output DTOs
     */
    public function __construct(
        public array   $data,
        ?string        $nextCursor,
        int            $limit,
    ) {
        $this->pagination = new PaginationMeta($nextCursor, $limit);
    }
}
