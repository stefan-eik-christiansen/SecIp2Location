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
        private readonly SystemConfigService $systemConfig,
        private readonly ApiRequestCoordinator $coordinator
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
            'provider' => 'ipapi.is',
            'cacheHit' => false,
            'error' => $reason,
        ];
    }

    /** @param array<string, mixed> $lookup */
    public function shouldForceOutsideContent(array $lookup): bool
    {
        $error = $lookup['error'] ?? null;

        // Missing consent or intentional deactivation is not an API failure.
        return is_string($error) && !in_array($error, ['consent_missing', 'api_disabled'], true);
    }

    /** @return array{latitude: float, longitude: float}|null */
    public function locate(?string $ip): ?array
    {
        return $this->lookup($ip)['coordinates'];
    }

    /** @return array<string, mixed> */
    public function lookup(?string $ip): array
    {
        if ($this->systemConfig->get(self::CONFIG_PREFIX . 'enabled') === false) {
            return $this->skippedLookup('api_disabled');
        }
        if ($ip === null || !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return $this->skippedLookup('invalid_or_private_ip');
        }

        $apiKey = $this->apiKey();
        $debug = $this->isDebugEnabled();
        $cacheKey = 'sec_ip2location_' . hash('sha256', implode('|', [
            'ipapi-de-v3-no-raw-response',
            $ip,
            $apiKey === '' ? 'anonymous' : hash('sha256', $apiKey),
            $debug ? 'debug' : 'normal',
        ]));

        try {
            // A provider lock takes precedence over old cached coordinates so every
            // block takes the same fallback path while the access is blocked.
            $blocked = $this->coordinator->status($apiKey);
            if ($blocked['active']) {
                return $this->blockedLookup($blocked);
            }

            $cached = $this->getCached($cacheKey, $debug);
            if ($cached !== null) {
                return $cached;
            }

            $timeout = $this->boundedFloat('timeoutSeconds', 2.5, 0.5, 10.0);
            // An advisory lock coordinates multiple CMS blocks and PHP workers
            // without persisting an IP address (or a reversible IP identifier).
            $flightName = $this->coordinator->acquireFlight($ip, $apiKey, $timeout + 2.0);
            if ($flightName === null) {
                return $this->failure('single_flight_timeout', $debug);
            }

            try {
                // The first worker may have filled the cache while we waited.
                $blocked = $this->coordinator->status($apiKey);
                if ($blocked['active']) {
                    return $this->blockedLookup($blocked);
                }
                $cached = $this->getCached($cacheKey, $debug);
                if ($cached !== null) {
                    return $cached;
                }
                $shared = $this->coordinator->sharedFlightResult($ip, $apiKey);
                if ($shared !== null) {
                    return [
                        'coordinates' => $shared['coordinates'] ?? null,
                        'apiResponse' => $debug ? ['status' => 'shared_flight_result'] : null,
                        'httpStatus' => $shared['httpStatus'] ?? null,
                        'provider' => 'ipapi.is',
                        'cacheHit' => true,
                        'error' => $shared['error'] ?? null,
                        'errorCode' => $shared['errorCode'] ?? null,
                    ];
                }

                // Reservations are atomic for all PHP workers on this database.
                if (!$this->coordinator->reserve($apiKey)) {
                    return $this->blockedLookup($this->coordinator->status($apiKey));
                }

                $result = $this->performRequest($ip, $apiKey, $timeout, $debug);
                $ttl = match ($result['error']) {
                    'request_limit_reached', 'access_blocked' => 0,
                    'location_unknown' => 21600,
                    'temporary_error', 'transport_error', 'invalid_api_response' => 60,
                    default => $result['coordinates'] !== null
                        ? $this->boundedInt('cacheTtlHours', 24, 1, 168) * 3600
                        : 60,
                };
                if ($ttl > 0) {
                    $this->coordinator->saveSharedFlightResult($ip, $apiKey, $result);
                    $item = $this->cache->getItem($cacheKey);
                    // Persist only the fields needed for matching and error diagnosis.
                    // Full provider responses (including IP addresses) exist only in
                    // the live debug response and are never persisted in cache.app.
                    $item->set([
                        'coordinates' => $result['coordinates'],
                        'httpStatus' => $result['httpStatus'],
                        'error' => $result['error'],
                        'errorCode' => $result['errorCode'] ?? null,
                        'expiresAt' => time() + $ttl,
                    ]);
                    $item->expiresAfter($ttl);
                    $this->cache->save($item);
                }

                return $result;
            } finally {
                $this->coordinator->releaseFlight($flightName);
            }
        } catch (\Throwable) {
            // DB/coordination failure must not trigger unbounded, unsynchronized
            // provider calls. No raw exception messages reach visitors.
            return $this->failure('coordination_failed', $debug);
        }
    }

    /** @return array<string, mixed>|null */
    private function getCached(string $cacheKey, bool $debug): ?array
    {
        $item = $this->cache->getItem($cacheKey);
        if (!$item->isHit() || !is_array($item->get())) {
            return null;
        }
        $saved = $item->get();

        return [
            'coordinates' => $saved['coordinates'] ?? null,
            'apiResponse' => $debug ? [
                'status' => 'cached_without_api_response',
                'reason' => 'provider_response_not_persisted',
            ] : null,
            'httpStatus' => $saved['httpStatus'] ?? null,
            'provider' => 'ipapi.is',
            'cacheHit' => true,
            'error' => $saved['error'] ?? null,
            'errorCode' => $saved['errorCode'] ?? null,
            'cacheExpiresAt' => $saved['expiresAt'] ?? null,
        ];
    }

    /** @param array<string, mixed> $status
     *  @return array<string, mixed>
     */
    private function blockedLookup(array $status): array
    {
        $reason = (string) ($status['reason'] ?? 'request_limit_reached');
        $error = in_array($reason, ['quota_exceeded', 'anonymous_daily_limit'], true)
            ? 'request_limit_reached'
            : 'access_blocked';
        $result = $this->failure($error, $this->isDebugEnabled());
        $result['httpStatus'] = $status['httpStatus'] ?? null;
        $result['errorCode'] = $status['errorCode'] ?? null;
        $result['lockReason'] = $reason;
        $result['lockUntil'] = $status['expiresAt'] ?? null;
        if ($this->isDebugEnabled()) {
            $result['apiResponse'] = [
                'status' => 'not_requested',
                'reason' => 'api_access_locked',
                'lockReason' => $reason,
            ];
        }

        return $result;
    }

    /** @return array<string, mixed> */
    private function failure(string $error, bool $debug): array
    {
        return [
            'coordinates' => null,
            'apiResponse' => $debug ? ['status' => 'not_requested', 'reason' => $error] : null,
            'httpStatus' => null,
            'provider' => 'ipapi.is',
            'cacheHit' => false,
            'error' => $error,
            'errorCode' => null,
        ];
    }

    /** @return array<string, mixed> */
    private function performRequest(string $ip, string $apiKey, float $timeout, bool $debug): array
    {
        $result = $this->failure('temporary_error', $debug);
        $result['apiResponse'] = null;
        $options = [
            'query' => ['q' => $ip],
            'timeout' => $timeout,
            'max_duration' => $timeout + 1.0,
        ];
        if ($apiKey !== '') {
            $options['headers'] = ['Authorization' => 'Bearer ' . $apiKey];
        }

        try {
            $response = $this->client->request('GET', 'https://de.ipapi.is/', $options);
            $status = $response->getStatusCode();
            $result['httpStatus'] = $status;
            $headers = $response->getHeaders(false);
            $header = static function (string $name) use ($headers): ?string {
                foreach ($headers as $key => $values) {
                    if (strcasecmp((string) $key, $name) === 0) {
                        return is_array($values) ? (string) ($values[0] ?? '') : (string) $values;
                    }
                }

                return null;
            };
            $this->coordinator->updateProviderQuota(
                $apiKey,
                $header('X-Quota-Remaining'),
                $header('X-Quota-Reset')
            );
            $body = $response->getContent(false);
            try {
                $parsed = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
                $data = is_array($parsed) ? $parsed : null;
            } catch (\JsonException) {
                $data = null;
            }
            // Only documented-style technical identifiers may be echoed in
            // debug responses or persisted as error codes in the state table.
            $code = is_string($data['error_code'] ?? null)
                && preg_match('/^[A-Z][A-Z0-9_]{0,79}$/D', $data['error_code']) === 1
                ? $data['error_code']
                : null;
            $result['errorCode'] = $code;
            if ($debug) {
                $result['apiResponse'] = $data !== null
                    ? $this->sanitizeApiResponse($data, $apiKey)
                    : [
                        'status' => 'invalid_api_response',
                        'httpStatus' => $status,
                        'reason' => 'non_json_response',
                    ];
                // Non-JSON response bodies can contain server diagnostics,
                // credentials or visitor data and must not reach the browser.
            }

            if ($status === 429) {
                $expiresAt = $this->coordinator->retryAt($header('Retry-After'));
                $this->coordinator->lock($apiKey, 'quota_exceeded', $status, $code, $expiresAt);
                $result['error'] = 'request_limit_reached';
                $result['lockReason'] = 'quota_exceeded';
                $result['lockUntil'] = $expiresAt;

                return $result;
            }

            if ($status === 403 || $status === 401) {
                $permanent = in_array($code, [
                    'ERR_FORBIDDEN_INVALID_API_KEY',
                    'ERR_FORBIDDEN_NOT_ALLOWED',
                    'ERR_FORBIDDEN_API_KEY_REQUIRED',
                ], true) || $status === 401;
                $reason = $permanent ? 'configuration_error' : 'firewall_blocked';
                $expiresAt = $permanent ? null : time() + 86400;
                $this->coordinator->lock($apiKey, $reason, $status, $code, $expiresAt);
                $result['error'] = 'access_blocked';
                $result['lockReason'] = $reason;
                $result['lockUntil'] = $expiresAt;

                return $result;
            }

            if ($status === 200 && $data !== null && !isset($data['error'])) {
                $result['coordinates'] = $this->extractCoordinates($data);
                $result['error'] = $result['coordinates'] === null ? 'location_unknown' : null;

                return $result;
            }

            $result['error'] = ($status === 200 && $data !== null)
                ? 'location_unknown'
                : ($data === null ? 'invalid_api_response' : 'temporary_error');
        } catch (\Throwable $exception) {
            $result['error'] = 'transport_error';
            if ($debug) {
                $result['apiResponse'] = [
                    'status' => 'transport_error',
                    'exceptionType' => get_class($exception),
                    'httpStatus' => $result['httpStatus'],
                ];
            }
        }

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

    /**
     * Read both documented ipapi.is result shapes. Anonymous lookups use flat
     * lat/lon fields; keyed lookups return location.latitude/longitude.
     *
     * @param array<string, mixed> $data
     * @return array{latitude: float, longitude: float}|null
     */
    private function extractCoordinates(array $data): ?array
    {
        $location = isset($data['location']) && is_array($data['location']) ? $data['location'] : [];
        $latitude = $location['latitude'] ?? $data['lat'] ?? null;
        $longitude = $location['longitude'] ?? $data['lon'] ?? null;

        if (!is_numeric($latitude) || !is_numeric($longitude)) {
            return null;
        }

        $latitude = (float) $latitude;
        $longitude = (float) $longitude;
        if (!is_finite($latitude) || !is_finite($longitude)
            || $latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            return null;
        }

        return ['latitude' => $latitude, 'longitude' => $longitude];
    }

    private function apiKey(): string
    {
        $value = $this->systemConfig->get(self::CONFIG_PREFIX . 'apiKey');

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
            $normalizedKey = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string) $key) ?? '');
            if (in_array($normalizedKey, [
                'key', 'apikey', 'xapikey', 'token', 'accesstoken', 'refreshtoken',
                'bearertoken', 'secret', 'clientsecret', 'password', 'authorization',
                'credentials',
            ], true)) {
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
