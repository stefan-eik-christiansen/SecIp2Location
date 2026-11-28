<?php declare(strict_types=1);

namespace Sec\Ip2Location\Service;

use Psr\Cache\CacheItemPoolInterface;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class GeoLocator
{
    private const CONFIG_PREFIX = 'SecIp2Location.config.';

    public function __construct(
        private readonly HttpClientInterface $client,
        private readonly CacheItemPoolInterface $cache,
        private readonly SystemConfigService $systemConfig
    ) {
    }

    public function isDebugEnabled(): bool
    {
        return $this->systemConfig->get(self::CONFIG_PREFIX . 'debugMode') === true;
    }

    /**
     * Resolve the visitor IP unless a public test IP has been configured AND
     * debug mode is active. The test IP is never taken from request parameters.
     *
     * @return array<string, mixed>
     */
    public function lookupForVisitor(?string $visitorIp): array
    {
        $testIp = $this->debugTestIp();
        if ($testIp !== null) {
            if (!filter_var($testIp, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                $result = $this->skippedLookup('invalid_debug_test_ip');
                $result['ipSource'] = 'debug_test_ip';

                return $result;
            }

            $result = $this->lookup($testIp);
            $result['ipSource'] = 'debug_test_ip';

            return $result;
        }

        $result = $this->lookup($visitorIp);
        $result['ipSource'] = 'visitor_ip';

        return $result;
    }

    private function debugTestIp(): ?string
    {
        if (!$this->isDebugEnabled()) {
            return null;
        }

        $value = $this->systemConfig->get(self::CONFIG_PREFIX . 'debugTestIp');
        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    public function isConsentRequired(): bool
    {
        // If the setting is not yet persisted after an update, opt-in is mandatory.
        return $this->systemConfig->get(self::CONFIG_PREFIX . 'consentRequired') !== false;
    }

    /**
     * Build an explicit diagnostic without resolving or transmitting a visitor IP.
     *
     * @return array<string, mixed>
     */
    public function skippedLookup(string $reason): array
    {
        return [
            'coordinates' => null,
            'apiResponse' => $this->isDebugEnabled() ? [
                'status' => 'not_requested',
                'reason' => $reason,
            ] : null,
            'httpStatus' => null,
            'provider' => $this->apiMode(),
            'cacheHit' => false,
            'error' => $reason,
        ];
    }

    /** @return array{latitude: float, longitude: float}|null */
    public function locate(?string $ip): ?array
    {
        return $this->lookup($ip)['coordinates'];
    }

    /**
     * @return array{
     *     coordinates: array{latitude: float, longitude: float}|null,
     *     apiResponse: array<string, mixed>|null,
     *     httpStatus: int|null,
     *     provider: string,
     *     cacheHit: bool,
     *     error: string|null
     * }
     */
    public function lookup(?string $ip): array
    {
        $provider = $this->apiMode();
        if ($this->systemConfig->get(self::CONFIG_PREFIX . 'enabled') === false) {
            return $this->skippedLookup('api_disabled');
        }

        if ($ip === null || !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return $this->skippedLookup('invalid_or_private_ip');
        }

        $apiKey = $provider === 'pro' ? $this->apiKey() : '';
        if ($provider === 'pro' && $apiKey === '') {
            return $this->skippedLookup('missing_pro_api_key');
        }

        $result = [
            'coordinates' => null,
            'apiResponse' => null,
            'httpStatus' => null,
            'provider' => $provider,
            'cacheHit' => false,
            'error' => null,
        ];

        // Do not use a Free result for Pro (or vice versa). A debug cache entry stores
        // the upstream response only while debugging is enabled, never in normal mode.
        $debug = $this->isDebugEnabled();
        $key = 'sec_ip2location_' . hash('sha256', implode('|', [
            'v2',
            $ip,
            $provider,
            $provider === 'pro' ? hash('sha256', $apiKey) : '',
            $debug ? 'debug' : 'normal',
        ]));
        $entry = $this->cache->getItem($key);

        if ($entry->isHit() && is_array($entry->get())) {
            $saved = $entry->get();

            return [
                'coordinates' => $saved['coordinates'] ?? null,
                'apiResponse' => $debug ? ($saved['apiResponse'] ?? [
                    'status' => 'cached_without_api_response',
                    'reason' => $saved['error'] ?? 'no_response_data',
                ]) : null,
                'httpStatus' => $saved['httpStatus'] ?? null,
                'provider' => $provider,
                'cacheHit' => true,
                'error' => $saved['error'] ?? null,
            ];
        }

        $timeout = $this->boundedFloat('timeoutSeconds', 2.5, 0.5, 10.0);
        $uri = $provider === 'pro'
            ? 'https://ipwhois.pro/' . rawurlencode($ip)
            : 'https://ipwho.is/' . rawurlencode($ip);

        $options = [
            'timeout' => $timeout,
            'max_duration' => $timeout + 1.0,
        ];

        if ($provider === 'pro') {
            // This provider documents authentication via a query parameter.
            // The key is never included in the response returned to the storefront.
            $options['query'] = ['key' => $apiKey];
        }

        try {
            $response = $this->client->request('GET', $uri, $options);
            $result['httpStatus'] = $response->getStatusCode();
            $body = $response->getContent(false);
            $data = null;

            try {
                $parsed = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
                if (is_array($parsed)) {
                    $data = $parsed;
                }
            } catch (\JsonException) {
                // Preserve a bounded body preview for diagnostics, without exposing the key.
            }

            if ($debug) {
                $result['apiResponse'] = $data !== null
                    ? $this->sanitizeApiResponse($data, $apiKey)
                    : [
                        'status' => 'invalid_api_response',
                        'httpStatus' => $result['httpStatus'],
                        'bodyPreview' => $this->redactString(substr($body, 0, 500), $apiKey),
                    ];
            }

            if ($result['httpStatus'] === 200
                && $data !== null
                && ($data['success'] ?? false) === true
                && is_numeric($data['latitude'] ?? null)
                && is_numeric($data['longitude'] ?? null)) {
                $latitude = (float) $data['latitude'];
                $longitude = (float) $data['longitude'];

                if ($latitude >= -90 && $latitude <= 90 && $longitude >= -180 && $longitude <= 180) {
                    $result['coordinates'] = ['latitude' => $latitude, 'longitude' => $longitude];
                }
            }

            if ($result['coordinates'] === null) {
                $result['error'] = $data === null ? 'invalid_api_response' : 'geolocation_failed';
            }
        } catch (\Throwable $exception) {
            // Never pass exception messages through to visitors: they may contain a Pro key.
            $result['error'] = 'transport_error';
            if ($debug) {
                $result['apiResponse'] = [
                    'status' => 'transport_error',
                    'exceptionType' => get_class($exception),
                    'httpStatus' => $result['httpStatus'],
                ];
            }
        }

        $ttl = $result['coordinates'] === null
            ? $this->boundedInt('errorTtlMinutes', 5, 1, 60) * 60
            : $this->boundedInt('cacheTtlHours', 24, 1, 168) * 3600;

        $entry->set([
            'coordinates' => $result['coordinates'],
            'apiResponse' => $debug ? $result['apiResponse'] : null,
            'httpStatus' => $result['httpStatus'],
            'error' => $result['error'],
        ]);
        $entry->expiresAfter($ttl);
        $this->cache->save($entry);

        return $result;
    }

    /** @param array{latitude: float, longitude: float}|null $point */
    public function distanceKm(?array $point, float $latitude, float $longitude): ?float
    {
        if ($point === null || $latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            return null;
        }

        $dLat = deg2rad($point['latitude'] - $latitude);
        $dLon = deg2rad($point['longitude'] - $longitude);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($latitude)) * cos(deg2rad($point['latitude'])) * sin($dLon / 2) ** 2;

        return 6371.0088 * 2 * asin(min(1.0, sqrt(max(0.0, $a))));
    }

    /** @param array{latitude: float, longitude: float}|null $point */
    public function within(?array $point, float $latitude, float $longitude, float $radiusKm): bool
    {
        $distance = $this->distanceKm($point, $latitude, $longitude);

        return $distance !== null && $radiusKm > 0 && $distance <= $radiusKm;
    }

    private function apiMode(): string
    {
        return $this->systemConfig->get(self::CONFIG_PREFIX . 'apiMode') === 'pro' ? 'pro' : 'free';
    }

    private function apiKey(): string
    {
        $value = $this->systemConfig->get(self::CONFIG_PREFIX . 'proApiKey');

        return is_string($value) ? trim($value) : '';
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function sanitizeApiResponse(array $data, string $apiKey): array
    {
        $result = [];
        foreach ($data as $key => $value) {
            if (preg_match('/^(key|api_?key|token|secret|password|authorization)$/i', (string) $key)) {
                $result[$key] = '[redacted]';
            } elseif (is_array($value)) {
                $result[$key] = $this->sanitizeApiResponse($value, $apiKey);
            } elseif (is_string($value) && $apiKey !== '') {
                $result[$key] = $this->redactString($value, $apiKey);
            } else {
                $result[$key] = $value;
            }
        }

        return $result;
    }

    private function redactString(string $value, string $apiKey): string
    {
        return $apiKey === '' ? $value : str_replace($apiKey, '[redacted]', $value);
    }

    private function boundedInt(string $name, int $default, int $min, int $max): int
    {
        $value = $this->systemConfig->get(self::CONFIG_PREFIX . $name);
        $number = is_numeric($value) ? (int) $value : $default;

        return max($min, min($max, $number));
    }

    private function boundedFloat(string $name, float $default, float $min, float $max): float
    {
        $value = $this->systemConfig->get(self::CONFIG_PREFIX . $name);
        $number = is_numeric($value) ? (float) $value : $default;

        return max($min, min($max, $number));
    }
}
