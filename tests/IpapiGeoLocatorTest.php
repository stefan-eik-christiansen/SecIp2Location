<?php declare(strict_types=1);

// Standalone dependency doubles permit the regression tests to run without
// booting Shopware. They exercise GeoLocator's real request and response path.
namespace Psr\Cache {
    interface CacheItemPoolInterface
    {
        public function getItem(string $key): mixed;

        public function save(mixed $item): bool;
    }
}

namespace Shopware\Core\System\SystemConfig {
    class SystemConfigService
    {
        public function __construct(private readonly array $settings = [])
        {
        }

        public function get(string $key): mixed
        {
            return $this->settings[$key] ?? null;
        }
    }
}

namespace Symfony\Contracts\HttpClient {
    interface HttpClientInterface
    {
        public function request(string $method, string $url, array $options = []): mixed;
    }
}

namespace {
    require_once __DIR__ . '/../src/Service/ApiRequestCoordinator.php';
    require_once __DIR__ . '/../src/Service/GeoLocator.php';

    use Psr\Cache\CacheItemPoolInterface;
    use Sec\Ip2Location\Service\GeoLocator;
    use Sec\Ip2Location\Service\ApiRequestCoordinator;
    use Shopware\Core\System\SystemConfig\SystemConfigService;
    use Symfony\Contracts\HttpClient\HttpClientInterface;

    class TestCoordinator extends ApiRequestCoordinator
    {
        public array $locks = [];
        public int $requests = 0;
        public int $flights = 0;
        public ?string $lastQuotaRemaining = null;

        public function __construct()
        {
        }

        public function status(string $apiKey): array
        {
            $reason = $this->locks[$apiKey]['reason'] ?? null;

            return [
                'active' => $reason !== null,
                'reason' => $reason,
                'expiresAt' => $this->locks[$apiKey]['expiresAt'] ?? null,
                'httpStatus' => $this->locks[$apiKey]['httpStatus'] ?? null,
                'errorCode' => $this->locks[$apiKey]['errorCode'] ?? null,
            ];
        }

        public function reserve(string $apiKey): bool
        {
            $this->requests++;

            return $this->status($apiKey)['active'] === false;
        }

        public function sharedFlightResult(string $ip, string $apiKey): ?array
        {
            return null;
        }

        public function saveSharedFlightResult(string $ip, string $apiKey, array $result): void
        {
        }

        public function acquireFlight(string $ip, string $apiKey, float $waitSeconds): ?string
        {
            $this->flights++;

            return 'test-flight';
        }

        public function releaseFlight(string $name): void
        {
        }

        public function lock(string $apiKey, string $reason, int $httpStatus, ?string $errorCode, ?int $expiresAt): void
        {
            $this->locks[$apiKey] = compact('reason', 'httpStatus', 'errorCode', 'expiresAt');
        }

        public function updateProviderQuota(string $apiKey, ?string $remaining, ?string $reset): void
        {
            $this->lastQuotaRemaining = $remaining;
        }
    }

    class TestCacheItem
    {
        private mixed $value = null;
        private bool $hit = false;
        public ?int $ttl = null;

        public function isHit(): bool
        {
            return $this->hit;
        }

        public function get(): mixed
        {
            return $this->value;
        }

        public function set(mixed $value): static
        {
            $this->value = $value;
            $this->hit = true;

            return $this;
        }

        public function expiresAfter(int $seconds): static
        {
            $this->ttl = $seconds;

            return $this;
        }
    }

    class TestCache implements CacheItemPoolInterface
    {
        public array $items = [];

        public function getItem(string $key): mixed
        {
            return $this->items[$key] ??= new TestCacheItem();
        }

        public function save(mixed $item): bool
        {
            return true;
        }
    }

    class TestResponse
    {
        public function __construct(private readonly int $status, private readonly string $body, private readonly array $headers = [])
        {
        }

        public function getStatusCode(): int
        {
            return $this->status;
        }

        public function getContent(bool $throw = true): string
        {
            return $this->body;
        }

        public function getHeaders(bool $throw = true): array
        {
            return $this->headers;
        }
    }

    class TestHttpClient implements HttpClientInterface
    {
        public array $calls = [];

        public function __construct(public array $responses = [])
        {
        }

        public function request(string $method, string $url, array $options = []): mixed
        {
            $this->calls[] = [$method, $url, $options];
            $response = array_shift($this->responses) ?? new TestResponse(500, '{}');
            if ($response instanceof \Throwable) {
                throw $response;
            }

            return $response;
        }
    }

    function checkGeo(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new \RuntimeException('FAILED: ' . $message);
        }

        echo "PASS {$message}\n";
    }

    function config(array $values = []): SystemConfigService
    {
        return new SystemConfigService(array_combine(
            array_map(fn (string $key): string => 'SecIp2Location.config.' . $key, array_keys($values)),
            array_values($values)
        ));
    }

    $cache = new TestCache();
    $http = new TestHttpClient([
        new TestResponse(200, json_encode(['ip' => '8.8.8.8', 'lat' => 37.386, 'lon' => -122.084])),
    ]);
    $locator = new GeoLocator($http, $cache, config(), new TestCoordinator());
    $result = $locator->lookup('8.8.8.8');
    checkGeo($result['coordinates'] === ['latitude' => 37.386, 'longitude' => -122.084], 'anonymous location fields (lat/lon)');
    checkGeo($http->calls[0][0] === 'GET'
        && $http->calls[0][1] === 'https://de.ipapi.is/'
        && $http->calls[0][2]['query'] === ['q' => '8.8.8.8']
        && !isset($http->calls[0][2]['headers']), 'anonymous request targets German endpoint without key');
    checkGeo($locator->lookup('8.8.8.8')['cacheHit'] === true && count($http->calls) === 1, 'cached anonymous request');

    $http = new TestHttpClient([
        new TestResponse(200, json_encode(['location' => ['latitude' => 48.11198, 'longitude' => -1.67429]])),
    ]);
    $locator = new GeoLocator($http, $cache, config(['apiKey' => '  scoped-key  ']), new TestCoordinator());
    $result = $locator->lookup('8.8.8.8');
    checkGeo($result['coordinates'] === ['latitude' => 48.11198, 'longitude' => -1.67429], 'keyed location fields');
    checkGeo(($http->calls[0][2]['headers']['Authorization'] ?? null) === 'Bearer scoped-key'
        && $http->calls[0][2]['query'] === ['q' => '8.8.8.8'], 'optional key only in Authorization header');
    checkGeo($result['cacheHit'] === false, 'keyed and anonymous caches isolated');

    $http = new TestHttpClient([
        new TestResponse(429, json_encode(['error' => 'Quota', 'error_code' => 'ERR_FREE_TIER_EXHAUSTED'])),
    ]);
    $locator = new GeoLocator($http, new TestCache(), config(), new TestCoordinator());
    $result = $locator->lookup('8.8.4.4');
    checkGeo($result['coordinates'] === null && $result['error'] === 'request_limit_reached', 'quota error selects outside branch');
    checkGeo($locator->shouldForceOutsideContent($result), 'quota error forces outside CMS content');

    $http = new TestHttpClient([
        new TestResponse(403, json_encode(['error' => 'Invalid key', 'error_code' => 'ERR_FORBIDDEN_INVALID_API_KEY'])),
    ]);
    $locator = new GeoLocator($http, new TestCache(), config(['apiKey' => 'bad-key']), new TestCoordinator());
    $result = $locator->lookup('8.8.4.4');
    checkGeo($result['coordinates'] === null && $result['error'] === 'access_blocked', 'invalid key selects outside branch');
    checkGeo($locator->shouldForceOutsideContent($result), 'invalid key forces outside CMS content');

    $http = new TestHttpClient([
        new TestResponse(200, json_encode(['location' => ['latitude' => null, 'longitude' => null]])),
        new TestResponse(200, json_encode(['location' => ['latitude' => 91, 'longitude' => 10]])),
    ]);
    $locator = new GeoLocator($http, new TestCache(), config(), new TestCoordinator());
    checkGeo($locator->lookup('8.8.4.4')['coordinates'] === null, 'missing coordinates rejected');
    checkGeo($locator->lookup('1.1.1.1')['coordinates'] === null, 'out-of-bounds coordinates rejected');

    $http = new TestHttpClient([
        new TestResponse(200, json_encode(['location' => ['latitude' => 48, 'longitude' => 11], 'api_key' => 'scoped-key'])),
    ]);
    $locator = new GeoLocator($http, new TestCache(), config(['apiKey' => 'scoped-key', 'debugMode' => true]), new TestCoordinator());
    $result = $locator->lookup('8.8.4.4');
    checkGeo($result['apiResponse']['api_key'] === '[redacted]', 'debug output redacts API key');

    $http = new TestHttpClient();
    $locator = new GeoLocator($http, new TestCache(), config(), new TestCoordinator());
    checkGeo($locator->lookup('127.0.0.1')['coordinates'] === null && $http->calls === [], 'private IP never transmitted');

    checkGeo(!$locator->shouldForceOutsideContent(['error' => 'consent_missing']), 'missing consent does not override outside hiding');
    checkGeo(!$locator->shouldForceOutsideContent(['error' => 'api_disabled']), 'disabled service does not override outside hiding');

    $coordinator = new TestCoordinator();
    $http = new TestHttpClient([
        new TestResponse(429, json_encode(['error_code' => 'ERR_FREE_TIER_EXHAUSTED']), [
            'retry-after' => ['300'],
        ]),
    ]);
    $locator = new GeoLocator($http, new TestCache(), config(), $coordinator);
    checkGeo($locator->lookup('9.9.9.9')['error'] === 'request_limit_reached', 'provider 429 sets global access lock');
    checkGeo($coordinator->status('')['reason'] === 'quota_exceeded', 'global quota lock has reason');
    $blocked = $locator->lookup('1.1.1.1');
    checkGeo($blocked['error'] === 'request_limit_reached' && count($http->calls) === 1,
        'quota lock prevents calls for other visitor IPs');

    $coordinator = new TestCoordinator();
    $http = new TestHttpClient([
        new TestResponse(403, json_encode(['error_code' => 'ERR_FORBIDDEN_INVALID_API_KEY'])),
    ]);
    $locator = new GeoLocator($http, new TestCache(), config(['apiKey' => 'bad-key']), $coordinator);
    checkGeo($locator->lookup('1.1.1.1')['error'] === 'access_blocked', 'invalid key triggers access lock');
    checkGeo($coordinator->status('bad-key')['reason'] === 'configuration_error'
        && $coordinator->status('bad-key')['expiresAt'] === null, 'invalid key stays locked until correction');

    $coordinator = new TestCoordinator();
    $http = new TestHttpClient([
        new TestResponse(200, json_encode(['location' => ['latitude' => null, 'longitude' => null]])),
    ]);
    $locator = new GeoLocator($http, new TestCache(), config(), $coordinator);
    $first = $locator->lookup('1.1.1.1');
    $second = $locator->lookup('1.1.1.1');
    checkGeo($first['error'] === 'location_unknown' && $second['cacheHit'] === true,
        'unknown location is cached separately');


    // Permanent regression tests for steps 4 and 5.
    $coordinator = new TestCoordinator();
    $cache = new TestCache();
    $http = new TestHttpClient([
        new TestResponse(200, json_encode(['location' => ['latitude' => null, 'longitude' => null]])),
    ]);
    $locator = new GeoLocator($http, $cache, config(), $coordinator);
    $unknown = $locator->lookup('4.4.4.4');
    $unknownItem = reset($cache->items);
    checkGeo($unknown['error'] === 'location_unknown' && $unknownItem->ttl === 21600,
        'unknown location is cached for six hours');

    foreach ([
        ['response' => new TestResponse(500, '{}'), 'error' => 'temporary_error'],
        ['response' => new TestResponse(200, '{invalid-json'), 'error' => 'invalid_api_response'],
        ['response' => new \RuntimeException('Do not expose transport details'), 'error' => 'transport_error'],
    ] as $case) {
        $cache = new TestCache();
        $http = new TestHttpClient([$case['response']]);
        $locator = new GeoLocator($http, $cache, config(), new TestCoordinator());
        $temporary = $locator->lookup('4.4.4.4');
        $temporaryItem = reset($cache->items);
        checkGeo($temporary['error'] === $case['error'] && $temporaryItem->ttl === 60,
            'temporary error uses a 60-second cache: ' . $case['error']);
        checkGeo($locator->shouldForceOutsideContent($temporary),
            'temporary error forces the common outside alternative: ' . $case['error']);
    }

    $cache = new TestCache();
    $http = new TestHttpClient([
        new TestResponse(200, json_encode([
            'ip' => '8.8.8.8',
            'location' => ['latitude' => 52.52, 'longitude' => 13.405],
            'Authorization' => 'Bearer secret-token',
            'nested' => ['client_secret' => 'secret-token'],
        ])),
    ]);
    $locator = new GeoLocator($http, $cache, config([
        'apiKey' => 'secret-token',
        'debugMode' => true,
        'cacheTtlHours' => 2,
    ]), new TestCoordinator());
    $live = $locator->lookup('8.8.8.8');
    $cached = $locator->lookup('8.8.8.8');
    $saved = reset($cache->items);
    checkGeo($live['apiResponse']['Authorization'] === '[redacted]'
        && $live['apiResponse']['nested']['client_secret'] === '[redacted]',
        'live debug output redacts nested credentials and bearer authorization');
    checkGeo($saved->ttl === 7200 && $saved->get()['coordinates']['latitude'] === 52.52,
        'configured success TTL remains effective');
    checkGeo(!array_key_exists('apiResponse', $saved->get())
        && !str_contains(json_encode($saved->get()), '8.8.8.8')
        && !str_contains(json_encode($saved->get()), 'secret-token'),
        'raw provider data, visitor IP and API key are not persisted in the result cache');
    checkGeo($cached['cacheHit'] === true && $cached['apiResponse']['status'] === 'cached_without_api_response',
        'debug cache hit clearly identifies that raw response was not persisted');
    checkGeo(count($http->calls) === 1,
        'successful cache hit does not trigger a second HTTP request');

    $coordinator = new TestCoordinator();
    $http = new TestHttpClient([
        new TestResponse(403, '', []),
    ]);
    $locator = new GeoLocator($http, new TestCache(), config(), $coordinator);
    $firewall = $locator->lookup('4.4.4.4');
    checkGeo($firewall['error'] === 'access_blocked'
        && $coordinator->status('')['reason'] === 'firewall_blocked'
        && $coordinator->status('')['expiresAt'] > time(),
        'unclassified HTTP 403 triggers temporary firewall lock');

    $coordinator = new TestCoordinator();
    $http = new TestHttpClient([
        new TestResponse(401, json_encode(['error' => 'Unauthorized'])),
    ]);
    $locator = new GeoLocator($http, new TestCache(), config(['apiKey' => 'invalid']), $coordinator);
    checkGeo($locator->lookup('4.4.4.4')['error'] === 'access_blocked'
        && $coordinator->status('invalid')['reason'] === 'configuration_error'
        && $coordinator->status('invalid')['expiresAt'] === null,
        'HTTP 401 locks the configured access until corrected or reset');

    $http = new TestHttpClient([
        new TestResponse(403, json_encode(['error_code' => 'ERR_FORBIDDEN_NOT_ALLOWED'])),
    ]);
    $coordinator = new TestCoordinator();
    $locator = new GeoLocator($http, new TestCache(), config(['apiKey' => 'not-allowed']), $coordinator);
    checkGeo($locator->lookup('4.4.4.4')['error'] === 'access_blocked'
        && $coordinator->status('not-allowed')['reason'] === 'configuration_error',
        'not-allowed provider code is classified as a configuration lock');

    $coordinator = new TestCoordinator();
    $http = new TestHttpClient([
        new TestResponse(200, json_encode(['location' => ['latitude' => 52, 'longitude' => 10]]), [
            'X-Quota-Remaining' => ['0'],
            'X-Quota-Reset' => ['1893456000'],
        ]),
    ]);
    $locator = new GeoLocator($http, new TestCache(), config(['apiKey' => 'paid-key']), $coordinator);
    checkGeo($locator->lookup('4.4.4.4')['error'] === null
        && $coordinator->lastQuotaRemaining === '0'
        && $coordinator->status('paid-key')['active'] === false,
        'zero quota header does not block accounts with optional purchased credits');

    echo "ipapi.is service tests passed.\n";
}
