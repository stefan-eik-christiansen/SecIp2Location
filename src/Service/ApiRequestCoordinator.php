<?php declare(strict_types=1);

namespace Sec\Ip2Location\Service;

use Doctrine\DBAL\Connection;

/**
 * Database-backed quota, circuit breaker and same-IP single-flight coordination.
 * State keys contain no visitor IPs or API credentials.
 */
class ApiRequestCoordinator
{
    private const ANONYMOUS_DAILY_LIMIT = 30;

    public function __construct(
        private readonly Connection $connection,
        private readonly string $secret
    ) {
    }

    public function accessId(string $apiKey): string
    {
        return $apiKey === '' ? 'anonymous' : 'key:' . hash('sha256', $apiKey);
    }

    /** @return array<string, mixed> */
    public function status(string $apiKey): array
    {
        $now = time();
        $accessId = $this->accessId($apiKey);
        $lock = $this->read($this->rowKey('lock', $accessId));
        $quota = $this->read($this->rowKey('quota', $accessId . '|' . gmdate('Y-m-d', $now)));
        $lockData = $lock['payload'];
        $active = isset($lockData['reason']) && ($lock['expiresAt'] === 0 || $lock['expiresAt'] > $now);

        return [
            'available' => true,
            'active' => $active,
            'accessMode' => $apiKey === '' ? 'anonymous' : 'keyed',
            'reason' => $active ? $lockData['reason'] : null,
            'httpStatus' => $active ? ($lockData['httpStatus'] ?? null) : null,
            'errorCode' => $active ? ($lockData['errorCode'] ?? null) : null,
            'expiresAt' => $active && $lock['expiresAt'] > 0 ? $lock['expiresAt'] : null,
            'usedToday' => (int) ($quota['payload']['used'] ?? 0),
            'dailyLimit' => $apiKey === '' ? self::ANONYMOUS_DAILY_LIMIT : null,
            'providerRemaining' => $apiKey !== '' ? ($quota['payload']['remaining'] ?? null) : null,
            'providerReset' => $apiKey !== '' ? ($quota['payload']['reset'] ?? null) : null,
        ];
    }

    /**
     * Reserve a request atomically. Only anonymous requests have a local hard cap.
     * Keyed accounts may have purchased credits, so headers never cause a local cap.
     */
    public function reserve(string $apiKey): bool
    {
        return $this->connection->transactional(function () use ($apiKey): bool {
            $now = time();
            $accessId = $this->accessId($apiKey);
            $lockKey = $this->rowKey('lock', $accessId);
            $lock = $this->lockedRow($lockKey);
            if (isset($lock['payload']['reason']) && ($lock['expiresAt'] === 0 || $lock['expiresAt'] > $now)) {
                return false;
            }

            $quotaKey = $this->rowKey('quota', $accessId . '|' . gmdate('Y-m-d', $now));
            $quota = $this->lockedRow($quotaKey);
            $data = $quota['payload'];
            $used = (int) ($data['used'] ?? 0);
            $probes = (int) ($data['probes'] ?? 0);
            if ($apiKey === '' && $used >= self::ANONYMOUS_DAILY_LIMIT && $probes === 0) {
                $this->write($lockKey, [
                    'reason' => 'anonymous_daily_limit',
                    'httpStatus' => 429,
                    'errorCode' => 'LOCAL_ANONYMOUS_DAILY_LIMIT',
                ], $this->nextUtcMidnight($now));

                return false;
            }

            $data['used'] = $used + 1;
            if ($apiKey === '' && $probes > 0) {
                $data['probes'] = $probes - 1;
            }
            $this->write($quotaKey, $data, $this->nextUtcMidnight($now));
            // Make the lock visible immediately after the final allowed
            // reservation, not only when the next visitor arrives.
            if ($apiKey === '' && $data['used'] >= self::ANONYMOUS_DAILY_LIMIT && ($data['probes'] ?? 0) === 0) {
                $this->write($lockKey, [
                    'reason' => 'anonymous_daily_limit',
                    'httpStatus' => 429,
                    'errorCode' => 'LOCAL_ANONYMOUS_DAILY_LIMIT',
                ], $this->nextUtcMidnight($now));
            }

            return true;
        });
    }

    public function lock(string $apiKey, string $reason, int $httpStatus, ?string $errorCode, ?int $expiresAt): void
    {
        $this->connection->transactional(function () use ($apiKey, $reason, $httpStatus, $errorCode, $expiresAt): void {
            $key = $this->rowKey('lock', $this->accessId($apiKey));
            $this->lockedRow($key);
            $this->write($key, [
                'reason' => $reason,
                'httpStatus' => $httpStatus,
                'errorCode' => $errorCode,
            ], $expiresAt ?? 0);
        });
    }

    /** Reset a local block; allow precisely one anonymous probe if the local budget is exhausted. */
    public function reset(string $apiKey): array
    {
        $this->connection->transactional(function () use ($apiKey): void {
            $now = time();
            $accessId = $this->accessId($apiKey);
            $lockKey = $this->rowKey('lock', $accessId);
            $this->lockedRow($lockKey);
            $this->write($lockKey, [], 0);

            if ($apiKey === '') {
                $quotaKey = $this->rowKey('quota', $accessId . '|' . gmdate('Y-m-d', $now));
                $quota = $this->lockedRow($quotaKey);
                $data = $quota['payload'];
                if ((int) ($data['used'] ?? 0) >= self::ANONYMOUS_DAILY_LIMIT) {
                    $data['probes'] = 1;
                    $this->write($quotaKey, $data, $this->nextUtcMidnight($now));
                }
            }
        });

        return $this->status($apiKey);
    }

    /** @param array<string, mixed> $headers */
    public function updateProviderQuota(string $apiKey, ?string $remaining, ?string $reset): void
    {
        if ($apiKey === '' || ($remaining === null && $reset === null)) {
            return;
        }

        $this->connection->transactional(function () use ($apiKey, $remaining, $reset): void {
            $now = time();
            $key = $this->rowKey('quota', $this->accessId($apiKey) . '|' . gmdate('Y-m-d', $now));
            $row = $this->lockedRow($key);
            $data = $row['payload'];
            if ($remaining !== null && ctype_digit($remaining)) {
                $data['remaining'] = (int) $remaining;
            }
            if ($reset !== null && ctype_digit($reset)) {
                $data['reset'] = (int) $reset;
            }
            $this->write($key, $data, $this->nextUtcMidnight($now));
        });
    }

    /**
     * Short shared result for workers whose cache.app is not shared between nodes.
     * Never persist the raw IP, API response or provider credentials.
     *
     * @return array<string, mixed>|null
     */
    public function sharedFlightResult(string $ip, string $apiKey): ?array
    {
        $row = $this->read($this->flightKey($ip, $apiKey));
        if ($row['expiresAt'] <= time()) {
            return null;
        }

        return $row['payload'] !== [] ? $row['payload'] : null;
    }

    /** @param array<string, mixed> $result */
    public function saveSharedFlightResult(string $ip, string $apiKey, array $result): void
    {
        $allowed = [
            'coordinates' => $result['coordinates'] ?? null,
            'httpStatus' => $result['httpStatus'] ?? null,
            'error' => $result['error'] ?? null,
            'errorCode' => $result['errorCode'] ?? null,
        ];
        $this->connection->transactional(function () use ($ip, $apiKey, $allowed): void {
            $key = $this->flightKey($ip, $apiKey);
            $this->lockedRow($key);
            $this->write($key, $allowed, time() + 30);
        });
    }

    private function flightKey(string $ip, string $apiKey): string
    {
        return $this->rowKey('flight', hash_hmac('sha256', $this->accessId($apiKey) . '|' . $ip, $this->secret));
    }

    /** Acquire a MySQL/MariaDB named lock shared by all PHP workers and shop nodes. */
    public function acquireFlight(string $ip, string $apiKey, float $waitSeconds): ?string
    {
        $name = 'secip:' . substr(hash_hmac('sha256', $this->accessId($apiKey) . '|' . $ip, $this->secret), 0, 56);
        $acquired = $this->connection->fetchOne('SELECT GET_LOCK(:name, :timeout)', [
            'name' => $name,
            'timeout' => max(0.0, min(12.0, $waitSeconds)),
        ]);

        return (int) $acquired === 1 ? $name : null;
    }

    public function releaseFlight(string $name): void
    {
        $this->connection->fetchOne('SELECT RELEASE_LOCK(:name)', ['name' => $name]);
    }

    public function nextUtcMidnight(?int $now = null): int
    {
        $now ??= time();

        return (int) (floor($now / 86400) + 1) * 86400;
    }

    public function retryAt(?string $value, ?int $now = null): int
    {
        $now ??= time();
        if ($value !== null && preg_match('/^\d+$/', trim($value))) {
            return $now + max(1, min(604800, (int) $value));
        }
        if ($value !== null) {
            $parsed = strtotime($value);
            if ($parsed !== false && $parsed > $now) {
                return min($now + 604800, $parsed);
            }
        }

        return $this->nextUtcMidnight($now);
    }

    /** @return array{payload: array<string, mixed>, expiresAt: int} */
    private function read(string $key): array
    {
        $row = $this->connection->fetchAssociative(
            'SELECT payload, expires_at FROM sec_ip2location_api_state WHERE state_key = :key',
            ['key' => $key]
        );

        return $this->decode($row ?: null);
    }

    /** @return array{payload: array<string, mixed>, expiresAt: int} */
    private function lockedRow(string $key): array
    {
        $this->connection->executeStatement(
            'INSERT IGNORE INTO sec_ip2location_api_state (state_key, payload, expires_at, created_at, updated_at) VALUES (:key, :payload, 0, NOW(3), NOW(3))',
            ['key' => $key, 'payload' => '{}']
        );
        $row = $this->connection->fetchAssociative(
            'SELECT payload, expires_at FROM sec_ip2location_api_state WHERE state_key = :key FOR UPDATE',
            ['key' => $key]
        );

        return $this->decode($row ?: null);
    }

    /** @param array<string, mixed> $data */
    private function write(string $key, array $data, int $expiry): void
    {
        $this->connection->executeStatement(
            'UPDATE sec_ip2location_api_state SET payload = :payload, expires_at = :expiry, updated_at = NOW(3) WHERE state_key = :key',
            ['key' => $key, 'payload' => json_encode($data, JSON_THROW_ON_ERROR), 'expiry' => $expiry]
        );
    }

    /** @param array<string, mixed>|null $row
     *  @return array{payload: array<string, mixed>, expiresAt: int}
     */
    private function decode(?array $row): array
    {
        $payload = $row === null ? null : json_decode((string) $row['payload'], true);

        return [
            'payload' => is_array($payload) ? $payload : [],
            'expiresAt' => $row === null ? 0 : (int) $row['expires_at'],
        ];
    }

    private function rowKey(string $kind, string $value): string
    {
        return hash('sha256', 'ipapi-de-v2|' . $kind . '|' . $value);
    }
}
