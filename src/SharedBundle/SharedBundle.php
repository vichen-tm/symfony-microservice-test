<?php

namespace App\SharedBundle;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

class SharedBundle extends AbstractBundle
{
    public function loadExtension(
        array $config,
        ContainerConfigurator $container,
        ContainerBuilder $builder,
    ): void {
        $container->services()
            ->load('App\\SharedBundle\\', __DIR__ . '/../SharedBundle/')
            ->exclude([
                __DIR__ . '/../SharedBundle/{Entity,Message,Dto,Enum}',
                __DIR__ . '/../SharedBundle/Http/PaginatedResponse.php',
                __DIR__ . '/../SharedBundle/Http/PaginationMeta.php',
                __DIR__ . '/../SharedBundle/Outbox/OutboxServiceInterface.php',
                __DIR__ . '/../SharedBundle/Outbox/AbstractOutboxService.php',
                __DIR__ . '/../SharedBundle/Outbox/AbstractOutboxPublishCommand.php',
            ])
            ->autowire()
            ->autoconfigure();
    }
}
