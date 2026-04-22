<?php

namespace App\SharedBundle\Http;

use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Factory for building standardised JSON error responses.
 *
 * Produces: { "error": { "code": "...", "message": "...", "details": {...} } }
 *
 * NOTE (prod): in a larger project the envelope structure and content-type
 * negotiation would be handled by a dedicated ResponseFactory or API Platform.
 */
final class ErrorResponseFactory
{
    /**
     * @param array<string, mixed>|null $details
     */
    public function create(
        string  $code,
        string  $message,
        int     $httpStatus = 400,
        ?array  $details = null,
    ): JsonResponse {
        $body = [
            'error' => [
                'code'    => $code,
                'message' => $message,
            ],
        ];

        if ($details !== null) {
            $body['error']['details'] = $details;
        }

        return new JsonResponse($body, $httpStatus);
    }
}
