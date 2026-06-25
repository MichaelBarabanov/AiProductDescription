<?php declare(strict_types=1);

namespace Micha\AiProductDescription;

use Shopware\Core\Framework\Plugin;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

class MichaAiProductDescription extends Plugin
{
    public function configureRoutes(RoutingConfigurator $routes, string $environment): void
    {
        if (!$this->isActive()) {
            return;
        }

        $routes->import(__DIR__ . '/Controller/', 'attribute');
    }
}
