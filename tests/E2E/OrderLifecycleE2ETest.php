<?php

declare(strict_types=1);

namespace App\Tests\E2E;

use App\Tests\E2E\Support\E2ETestCase;
use Symfony\Component\Uid\Uuid;

/**
 * End-to-end checks for the observable behavior across both services.
 */
final class OrderLifecycleE2ETest extends E2ETestCase
{
    /**
     * Happy path: product sync, reservation, cancellation, compensation.
     */
    public function testFullOrderLifecyclePendingToConfirmedToCancelledAndStockRestored(): void
    {
        $res = $this->request('POST', $this->productBaseUrl . '/products', [
            'name'     => 'E2E Widget ' . uniqid(),
            'price'    => 9.99,
            'quantity' => 5,
        ]);
        self::assertSame(201, $res['status'], 'POST /products should return 201');
        $productId = $res['body']['id'];

        $order = $this->pollUntil(function () use ($productId): ?array {
            $res = $this->request('POST', $this->orderBaseUrl . '/orders', [
                'customerName' => 'E2E Alice',
                'items'        => [['productId' => $productId, 'quantity' => 2]],
            ]);
            if ($res['status'] === 201) {
                return $res['body'];
            }
            if (($res['body']['error']['code'] ?? null) === 'PRODUCT_NOT_IN_CATALOG') {
                return null;
            }
            self::fail('Unexpected response creating order: ' . json_encode($res));
        });

        self::assertSame('PENDING', $order['status']);
        $orderId = $order['orderId'];

        $this->pollOrderStatus($orderId, 'CONFIRMED');

        $cancel = $this->request('POST', $this->orderBaseUrl . '/orders/' . $orderId . '/cancel');
        self::assertSame(200, $cancel['status']);
        self::assertSame('CANCELLING', $cancel['body']['status']);

        $this->pollOrderStatus($orderId, 'CANCELLED');

        $product = $this->pollUntil(function () use ($productId): ?array {
            $res = $this->request('GET', $this->productBaseUrl . '/products/' . $productId);
            if ($res['status'] === 200 && $res['body']['quantity'] === 5) {
                return $res['body'];
            }

            return null;
        });

        self::assertSame(5, $product['quantity'], 'Stock should be fully restored after cancellation');
    }

    /**
     * Synchronous projection validation rejects orders before async reservation.
     */
    public function testCreateOrderReturnsInsufficientStockWhenProjectedStockExceeded(): void
    {
        $res = $this->request('POST', $this->productBaseUrl . '/products', [
            'name'     => 'E2E Scarce ' . uniqid(),
            'price'    => 19.99,
            'quantity' => 1,
        ]);
        self::assertSame(201, $res['status']);
        $productId = $res['body']['id'];

        $response = $this->pollUntil(function () use ($productId): ?array {
            $res = $this->request('POST', $this->orderBaseUrl . '/orders', [
                'customerName' => 'E2E Bob',
                'items'        => [['productId' => $productId, 'quantity' => 2]],
            ]);
            $code = $res['body']['error']['code'] ?? null;
            if ($code === 'INSUFFICIENT_STOCK') {
                return $res;
            }
            if ($code === 'PRODUCT_NOT_IN_CATALOG') {
                return null;
            }
            self::fail('Unexpected response: ' . json_encode($res));
        });

        self::assertSame(422, $response['status']);
        self::assertSame('INSUFFICIENT_STOCK', $response['body']['error']['code']);
    }

    /**
     * Stale projection: local precheck passes, authoritative Product stock rejects.
     */
    public function testOrderRejectedWhenProductProjectionIsStaleAndAuthoritativeStockRejectsReservation(): void
    {
        $productId = Uuid::v4()->toRfc4122();
        $name = 'E2E Stale Projection ' . uniqid();

        $this->insertProductFixture(
            id: $productId,
            name: $name,
            price: '4.99',
            quantity: 0,
        );
        $this->insertProductProjectionFixture(
            id: $productId,
            name: $name,
            price: '4.99',
            quantity: 1,
        );

        $res = $this->request('POST', $this->orderBaseUrl . '/orders', [
            'customerName' => 'E2E Carol',
            'items'        => [['productId' => $productId, 'quantity' => 1]],
        ]);

        self::assertSame(201, $res['status'], 'Stale projection should allow local order precheck.');
        self::assertSame('PENDING', $res['body']['status']);

        $this->pollOrderStatus($res['body']['orderId'], 'REJECTED');
    }
}
