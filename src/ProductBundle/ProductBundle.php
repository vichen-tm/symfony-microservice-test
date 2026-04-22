<?php

namespace App\ProductBundle;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

class ProductBundle extends AbstractBundle
{
    public function loadExtension(
        array $config,
        ContainerConfigurator $container,
        ContainerBuilder $builder,
    ): void {
        $container->services()
            ->load('App\\ProductBundle\\', __DIR__ . '/../ProductBundle/')
            ->exclude([__DIR__ . '/../ProductBundle/{Entity,Dto,Migrations,Action/Dto/Input,Action/Dto/Output}'])
            ->autowire()
            ->autoconfigure();

    }

    public function prependExtension(
        ContainerConfigurator $container,
        ContainerBuilder $builder,
    ): void {
        $service = $_SERVER['APP_SERVICE'] ?? $_ENV['APP_SERVICE'] ?? null;

        $builder->prependExtensionConfig('doctrine', [
            'orm' => [
                'mappings' => [
                    'ProductBundle' => [
                        'is_bundle' => false,
                        'dir' => __DIR__ . '/Entity',
                        'prefix' => 'App\\ProductBundle\\Entity',
                        'type' => 'attribute',
                    ],
                ],
            ],
        ]);

        if ($service === 'product') {
            $builder->prependExtensionConfig('doctrine_migrations', [
                'migrations_paths' => [
                    'DoctrineMigrations' => '%kernel.project_dir%/src/ProductBundle/Migrations',
                ],
            ]);
        }
    }
}
