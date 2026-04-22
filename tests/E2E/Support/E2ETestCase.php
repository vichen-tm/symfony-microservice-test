<?php

declare(strict_types=1);

namespace App\Tests\E2E\Support;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Base class for destructive E2E checks against the normal dev stack.
 */
abstract class E2ETestCase extends TestCase
{
    protected string $productBaseUrl;
    protected string $orderBaseUrl;
    private HttpClientInterface $httpClient;
    private string $rabbitManagementUrl;
    private string $rabbitVhost;
    /** @var array<string, mixed>|null */
    private ?array $lastHttpResponse = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->productBaseUrl = rtrim(getenv('PRODUCT_BASE_URL') ?: 'http://product-nginx/api/v1', '/');
        $this->orderBaseUrl   = rtrim(getenv('ORDER_BASE_URL') ?: 'http://order-nginx/api/v1', '/');
        $this->rabbitManagementUrl = rtrim(getenv('RABBITMQ_MANAGEMENT_URL') ?: 'http://rabbitmq:15672', '/');
        $this->rabbitVhost = getenv('RABBITMQ_VHOST') ?: '/';
        $this->httpClient = HttpClient::create([
            'max_duration' => 10,
            'timeout' => 5,
        ]);
        $this->resetE2eState();
    }

    /**
     * @param  array<string, mixed>|null $body
     * @return array{status: int, body: array<string, mixed>}
     */
    protected function request(string $method, string $url, ?array $body = null): array
    {
        $options = [
            'headers' => ['Accept' => 'application/json'],
        ];
        if ($body !== null) {
            $options['json'] = $body;
        }

        $response = $this->httpClient->request($method, $url, $options);
        $status = $response->getStatusCode();
        $raw = $response->getContent(false);
        $decoded = $raw !== ''
            ? json_decode($raw, true, 512, JSON_THROW_ON_ERROR)
            : [];

        $this->lastHttpResponse = [
            'method' => $method,
            'url' => $url,
            'status' => $status,
            'body' => $decoded,
        ];

        return ['status' => $status, 'body' => $decoded];
    }

    /**
     * @template T
     * @param  callable(): ?T $check
     * @return T
     */
    protected function pollUntil(callable $check, int $timeoutSeconds = 15): mixed
    {
        $deadline = time() + $timeoutSeconds;
        while (time() <= $deadline) {
            $result = $check();
            if ($result !== null) {
                return $result;
            }
            sleep(1);
        }

        self::fail(sprintf(
            'Condition not met within %d seconds. Last HTTP response: %s',
            $timeoutSeconds,
            json_encode($this->lastHttpResponse, JSON_THROW_ON_ERROR),
        ));
    }

    /** @return array<string, mixed> */
    protected function pollOrderStatus(string $orderId, string $expectedStatus): array
    {
        return $this->pollUntil(function () use ($orderId, $expectedStatus): ?array {
            $res = $this->request('GET', $this->orderBaseUrl . '/orders/' . $orderId);
            if ($res['status'] === 200 && $res['body']['status'] === $expectedStatus) {
                return $res['body'];
            }

            return null;
        });
    }

    protected function insertProductFixture(
        string $id,
        string $name,
        string $price,
        int $quantity,
    ): void {
        $stmt = $this->productPdo()->prepare(
            'INSERT INTO products (id, name, price, quantity, created_at, updated_at)
             VALUES (:id, :name, :price, :quantity, NOW(), NOW())',
        );
        $stmt->execute([
            'id' => $id,
            'name' => $name,
            'price' => $price,
            'quantity' => $quantity,
        ]);
    }

    protected function insertProductProjectionFixture(
        string $id,
        string $name,
        string $price,
        int $quantity,
    ): void {
        $stmt = $this->orderPdo()->prepare(
            'INSERT INTO product_projections (id, name, price, quantity, updated_at)
             VALUES (:id, :name, :price, :quantity, NOW())',
        );
        $stmt->execute([
            'id' => $id,
            'name' => $name,
            'price' => $price,
            'quantity' => $quantity,
        ]);
    }

    private function resetE2eState(): void
    {
        $this->productPdo()->exec(
            'TRUNCATE TABLE products, outbox_messages, processed_messages, messenger_messages RESTART IDENTITY CASCADE',
        );
        $this->orderPdo()->exec(
            'TRUNCATE TABLE order_items, orders, product_projections, outbox_messages, processed_messages, messenger_messages RESTART IDENTITY CASCADE',
        );

        foreach (['product_events_queue', 'stock_commands_queue', 'stock_results_queue'] as $queue) {
            $this->purgeQueue($queue);
        }
    }

    private function purgeQueue(string $queue): void
    {
        $response = $this->httpClient->request(
            'DELETE',
            sprintf(
                '%s/api/queues/%s/%s/contents',
                $this->rabbitManagementUrl,
                rawurlencode($this->rabbitVhost),
                rawurlencode($queue),
            ),
            [
                'auth_basic' => [
                    getenv('RABBITMQ_USER') ?: 'rabbit_user',
                    getenv('RABBITMQ_PASSWORD') ?: 'rabbit_pass',
                ],
                'json' => ['mode' => 'delete'],
            ],
        );

        $response->getContent(false);
    }

    private function productPdo(): \PDO
    {
        return $this->pdo(
            dsn: getenv('PRODUCT_DB_DSN') ?: 'pgsql:host=product-db;port=5432;dbname=product_db',
            user: getenv('PRODUCT_DB_USER') ?: 'product_user',
            password: getenv('PRODUCT_DB_PASSWORD') ?: 'product_pass',
        );
    }

    private function orderPdo(): \PDO
    {
        return $this->pdo(
            dsn: getenv('ORDER_DB_DSN') ?: 'pgsql:host=order-db;port=5432;dbname=order_db',
            user: getenv('ORDER_DB_USER') ?: 'order_user',
            password: getenv('ORDER_DB_PASSWORD') ?: 'order_pass',
        );
    }

    private function pdo(string $dsn, string $user, string $password): \PDO
    {
        return new \PDO($dsn, $user, $password, [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
        ]);
    }
}
