<?php

namespace App\ProductBundle\Action;

use Doctrine\DBAL\Connection;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
#[Route('/api/v1')]
class HealthAction
{
    #[Route('/health', name: 'product_health', methods: ['GET'])]
    public function __invoke(Connection $connection): JsonResponse
    {
        try {
            $connection->executeQuery('SELECT 1');
            $dbStatus = 'connected';
        } catch (\Throwable $e) {
            $dbStatus = 'error: ' . $e->getMessage();
        }

        return new JsonResponse([
            'status' => 'ok',
            'service' => 'product-service',
            'database' => $dbStatus,
        ]);
    }
}
