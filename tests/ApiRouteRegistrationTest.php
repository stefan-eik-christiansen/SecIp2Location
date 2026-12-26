<?php declare(strict_types=1);

namespace Shopware\Core\Framework {
    // Minimal fixture: the real plugin hooks into Shopware's bundle routing.
    class Plugin
    {
        private bool $active = true;

        public function isActive(): bool
        {
            return $this->active;
        }

        public function setActive(bool $active): void
        {
            $this->active = $active;
        }

        public function getPath(): string
        {
            return \dirname(__DIR__) . '/src';
        }
    }
}

namespace Symfony\Component\Routing\Loader\Configurator {
    class RouteConfigurator
    {
        /** @var array<string, mixed> */
        public array $definition = [];

        public function controller(string $value): self
        {
            $this->definition['controller'] = $value;

            return $this;
        }

        /** @param list<string> $methods */
        public function methods(array $methods): self
        {
            $this->definition['methods'] = $methods;

            return $this;
        }

        /** @param array<string, mixed> $defaults */
        public function defaults(array $defaults): self
        {
            $this->definition['defaults'] = $defaults;

            return $this;
        }
    }

    class RoutingConfigurator
    {
        /** @var array<string, array<string, mixed>> */
        public array $routes = [];

        /** @var list<array{resource: string, type: string}> */
        public array $imports = [];

        public function import(string $resource, string $type): void
        {
            $this->imports[] = ['resource' => $resource, 'type' => $type];
        }

        public function add(string $name, string $path): RouteConfigurator
        {
            $route = new RouteConfigurator();
            $route->definition = ['path' => $path];
            $this->routes[$name] = &$route->definition;

            return $route;
        }
    }
}

namespace {
    use Sec\Ip2Location\Controller\ApiStatusController;
    use Sec\Ip2Location\SecIp2Location;
    use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

    function checkApiRoute(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new \RuntimeException('FAILED: ' . $message);
        }

        echo "PASS {$message}\n";
    }

    require __DIR__ . '/../src/SecIp2Location.php';
    $plugin = new SecIp2Location();
    $routing = new RoutingConfigurator();
    $plugin->configureRoutes($routing, 'prod');

    checkApiRoute($routing->imports === [[
        'resource' => \dirname(__DIR__) . '/src/Controller/LocationBlockController.php',
        'type' => 'attribute',
    ]], 'active plugin registers the storefront controller using an absolute path');

    $status = $routing->routes['api.action.sec-ip2location.api-status'] ?? [];
    checkApiRoute(
        ($status['path'] ?? null) === '/api/_action/sec-ip2location/api-status'
            && ($status['controller'] ?? null) === ApiStatusController::class . '::status'
            && ($status['methods'] ?? null) === ['GET']
            && ($status['defaults']['_routeScope'] ?? null) === ['api']
            && ($status['defaults']['_acl'] ?? null) === ['system_config:read'],
        'GET API status route is registered via the plugin hook with correct scope and ACL'
    );

    $reset = $routing->routes['api.action.sec-ip2location.api-status.reset'] ?? [];
    checkApiRoute(
        ($reset['path'] ?? null) === '/api/_action/sec-ip2location/api-status/reset'
            && ($reset['controller'] ?? null) === ApiStatusController::class . '::reset'
            && ($reset['methods'] ?? null) === ['POST']
            && ($reset['defaults']['_routeScope'] ?? null) === ['api']
            && ($reset['defaults']['_acl'] ?? null) === ['system_config:update'],
        'POST API reset route is registered via the plugin hook with correct scope and ACL'
    );

    checkApiRoute(
        !is_file(__DIR__ . '/../src/Resources/config/routes.php')
            && !is_file(__DIR__ . '/../src/Resources/config/routes.xml'),
        'no redundant route files can compete with the plugin registration hook'
    );

    $plugin->setActive(false);
    $inactiveRouting = new RoutingConfigurator();
    $plugin->configureRoutes($inactiveRouting, 'prod');
    checkApiRoute($inactiveRouting->routes === [] && $inactiveRouting->imports === [],
        'inactive plugin registers no routes');

    echo "API route registration tests passed.\n";
}
