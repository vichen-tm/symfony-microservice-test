<?php

namespace App\OrderBundle;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

class OrderBundle extends AbstractBundle
{
    public function loadExtension(
        array $config,
        ContainerConfigurator $container,
        ContainerBuilder $builder,
    ): void {
        $container->services()
            ->load('App\\OrderBundle\\', __DIR__ . '/../OrderBundle/')
            ->exclude([__DIR__ . '/../OrderBundle/{Entity,Exception,Migrations,Action/Dto/Input,Action/Dto/Output}'])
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
                    'OrderBundle' => [
                        'is_bundle' => false,
                        'dir' => __DIR__ . '/Entity',
                        'prefix' => 'App\\OrderBundle\\Entity',
                        'type' => 'attribute',
                    ],
                ],
            ],
        ]);

        if ($service === 'order') {
            $builder->prependExtensionConfig('doctrine_migrations', [
                'migrations_paths' => [
                    'DoctrineMigrations' => '%kernel.project_dir%/src/OrderBundle/Migrations',
                ],
            ]);
        }
    }
}
