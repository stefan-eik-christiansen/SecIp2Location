<?php declare(strict_types=1);

namespace Sec\Ip2Location;

use Sec\Ip2Location\Controller\ApiStatusController;
use Shopware\Core\Framework\Plugin;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

class SecIp2Location extends Plugin
{
    public function configureRoutes(RoutingConfigurator $routes, string $environment): void
    {
        if (!$this->isActive()) {
            return;
        }

        // The bundle's route hook is invoked by Shopware 6.6. Register the
        // controllers here to avoid depending on optional route-file imports.
        $routes->import($this->getPath() . '/Controller/LocationBlockController.php', 'attribute');

        $routes->add('api.action.sec-ip2location.api-status', '/api/_action/sec-ip2location/api-status')
            ->controller(ApiStatusController::class . '::status')
            ->methods(['GET'])
            ->defaults([
                '_routeScope' => ['api'],
                '_acl' => ['system_config:read'],
            ]);

        $routes->add('api.action.sec-ip2location.api-status.reset', '/api/_action/sec-ip2location/api-status/reset')
            ->controller(ApiStatusController::class . '::reset')
            ->methods(['POST'])
            ->defaults([
                '_routeScope' => ['api'],
                '_acl' => ['system_config:update'],
            ]);
    }
}
