<?php

namespace App\Tests\E2E;

use App\Tests\E2E\Support\E2ETestCase;

final class HttpHealthTest extends E2ETestCase
{
    public function testProductAndOrderHealthEndpointsRespond(): void
    {
        $product = $this->request('GET', $this->productBaseUrl . '/health');
        $order = $this->request('GET', $this->orderBaseUrl . '/health');

        self::assertSame(200, $product['status']);
        self::assertSame(200, $order['status']);
        self::assertSame('product-service', $product['body']['service']);
        self::assertSame('order-service', $order['body']['service']);
        self::assertSame('connected', $product['body']['database']);
        self::assertSame('connected', $order['body']['database']);
    }
}
