<?php

namespace App\Tests\Support;

trait JsonRequestTrait
{
    /** @return array<string, mixed> */
    protected function json(string $method, string $uri, mixed $body = null): array
    {
        $this->client->request(
            method:  $method,
            uri:     $uri,
            server:  ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'],
            content: $body !== null ? json_encode($body, JSON_THROW_ON_ERROR) : '',
        );

        return json_decode(
            (string) $this->client->getResponse()->getContent(),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );
    }
}
