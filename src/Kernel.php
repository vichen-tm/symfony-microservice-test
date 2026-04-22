<?php

namespace App;

use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    public function getCacheDir(): string
    {
        $service = $_SERVER['APP_SERVICE'] ?? $_ENV['APP_SERVICE'] ?? '';
        return $this->getProjectDir() . '/var/cache/' . ($service ? $service . '-' : '') . $this->environment;
    }

    public function getLogDir(): string
    {
        $service = $_SERVER['APP_SERVICE'] ?? $_ENV['APP_SERVICE'] ?? '';
        return $this->getProjectDir() . '/var/log/' . ($service ?: 'app');
    }

    private function configureRoutes(RoutingConfigurator $routes): void
    {
        $configDir = $this->getConfigDir();

        $routes->import($configDir.'/{routes}/'.$this->environment.'/*.{php,yaml}');
        $routes->import($configDir.'/{routes}/*.{php,yaml}');

        if (is_file($configDir.'/routes.yaml')) {
            $routes->import($configDir.'/routes.yaml');
        } else {
            $routes->import($configDir.'/{routes}.php');
        }

        if (false !== ($fileName = (new \ReflectionObject($this))->getFileName())) {
            $routes->import($fileName, 'attribute');
        }

        foreach ($this->getBundles() as $bundle) {
            $reflected = new \ReflectionObject($bundle);
            $bundleDir = \dirname($reflected->getFileName());
            $actionDir = $bundleDir . '/Action';
            if (is_dir($actionDir)) {
                $routes->import($actionDir, 'attribute');
            }
        }
    }
}
