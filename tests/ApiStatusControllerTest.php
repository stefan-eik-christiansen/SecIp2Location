<?php declare(strict_types=1);

namespace Shopware\Core\System\SystemConfig {
    class SystemConfigService
    {
        public function __construct(private readonly array $values)
        {
        }

        public function get(string $key): mixed
        {
            return $this->values[$key] ?? null;
        }
    }
}

namespace Symfony\Component\HttpFoundation {
    class JsonResponse
    {
        public function __construct(private readonly array $data)
        {
        }

        public function getData(): array
        {
            return $this->data;
        }
    }
}

namespace Symfony\Component\Routing\Attribute {
    #[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD)]
    class Route
    {
        public function __construct(
            public readonly ?string $path = null,
            public readonly ?string $name = null,
            public readonly array $defaults = [],
            public readonly array $methods = []
        ) {
        }
    }
}

namespace Sec\Ip2Location\Service {
    class ApiRequestCoordinator
    {
        public array $calls = [];

        public function status(string $apiKey): array
        {
            $this->calls[] = ['status', $apiKey];

            return ['active' => false, 'accessMode' => $apiKey === '' ? 'anonymous' : 'keyed'];
        }

        public function reset(string $apiKey): array
        {
            $this->calls[] = ['reset', $apiKey];

            return ['active' => false, 'accessMode' => $apiKey === '' ? 'anonymous' : 'keyed'];
        }
    }
}

namespace {
    require_once __DIR__ . '/../src/Controller/ApiStatusController.php';

    use Sec\Ip2Location\Controller\ApiStatusController;
    use Sec\Ip2Location\Service\ApiRequestCoordinator;
    use Shopware\Core\System\SystemConfig\SystemConfigService;
    use Symfony\Component\Routing\Attribute\Route;

    function checkController(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new \RuntimeException('FAILED: ' . $message);
        }

        echo "PASS {$message}\n";
    }

    $coordinator = new ApiRequestCoordinator();
    $settings = new SystemConfigService(['SecIp2Location.config.apiKey' => ' key-secret ']);
    $controller = new ApiStatusController($coordinator, $settings);

    checkController($controller->status()->getData()['accessMode'] === 'keyed'
        && $coordinator->calls[0] === ['status', 'key-secret'],
        'API status reads only the configured key and trims whitespace');
    checkController($controller->reset()->getData()['active'] === false
        && $coordinator->calls[1] === ['reset', 'key-secret'],
        'manual reset uses the same API access as status');
    checkController(!str_contains(json_encode($controller->status()->getData()), 'key-secret'),
        'status response does not return the configured API key');

    $anonymousCoordinator = new ApiRequestCoordinator();
    $anonymous = new ApiStatusController($anonymousCoordinator, new SystemConfigService([]));
    checkController($anonymous->status()->getData()['accessMode'] === 'anonymous'
        && $anonymousCoordinator->calls[0] === ['status', ''],
        'missing API key selects the anonymous access');

    $classRoutes = (new \ReflectionClass(ApiStatusController::class))->getAttributes(Route::class);
    checkController(count($classRoutes) === 1
        && $classRoutes[0]->newInstance()->defaults['_routeScope'] === ['api'],
        'API controller remains in the Shopware API route scope');

    $statusRoute = (new \ReflectionMethod(ApiStatusController::class, 'status'))->getAttributes(Route::class)[0]->newInstance();
    $resetRoute = (new \ReflectionMethod(ApiStatusController::class, 'reset'))->getAttributes(Route::class)[0]->newInstance();

    checkController($statusRoute->methods === ['GET']
        && $statusRoute->defaults['_acl'] === ['system_config:read'],
        'status route requires system configuration read privilege');
    checkController($resetRoute->methods === ['POST']
        && $resetRoute->defaults['_acl'] === ['system_config:update'],
        'reset route requires system configuration update privilege and is not GET');

    class UnavailableCoordinator extends ApiRequestCoordinator
    {
        public function status(string $apiKey): array
        {
            throw new \RuntimeException('SQLSTATE: sensitive database details');
        }

        public function reset(string $apiKey): array
        {
            throw new \RuntimeException('SQLSTATE: sensitive database details');
        }
    }

    $unavailable = new ApiStatusController(new UnavailableCoordinator(), $settings);
    $missingState = $unavailable->status()->getData();
    checkController($missingState['available'] === false
        && $missingState['reason'] === 'state_unavailable'
        && !str_contains(json_encode($missingState), 'SQLSTATE'),
        'unavailable persistence is detected without leaking exceptions');
    checkController($unavailable->reset()->getData()['available'] === false,
        'reset failures cannot appear as successful');

    echo "API status controller tests passed.\n";
}
