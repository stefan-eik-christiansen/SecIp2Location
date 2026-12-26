<?php declare(strict_types=1);

// Standalone state-contract tests. A real MySQL concurrency test is still
// required in the Shopware integration environment.
namespace Doctrine\DBAL {
    class Connection
    {
        /** @var array<string, array{payload: string, expires_at: int}> */
        public array $rows = [];
        /** @var array<string, bool> */
        public array $namedLocks = [];

        public function transactional(callable $callback): mixed
        {
            return $callback($this);
        }

        public function executeStatement(string $sql, array $params = []): int
        {
            $key = $params['key'];
            if (str_starts_with($sql, 'INSERT IGNORE')) {
                $this->rows[$key] ??= ['payload' => '{}', 'expires_at' => 0];
            } elseif (str_starts_with($sql, 'UPDATE')) {
                $this->rows[$key] = [
                    'payload' => $params['payload'],
                    'expires_at' => $params['expiry'],
                ];
            }

            return 1;
        }

        public function fetchAssociative(string $sql, array $params = []): array|false
        {
            return $this->rows[$params['key']] ?? false;
        }

        public function fetchOne(string $sql, array $params = []): int
        {
            $key = $params['name'];
            if (str_contains($sql, 'RELEASE_LOCK')) {
                unset($this->namedLocks[$key]);

                return 1;
            }
            if (isset($this->namedLocks[$key])) {
                return 0;
            }
            $this->namedLocks[$key] = true;

            return 1;
        }
    }
}

namespace {
    require_once __DIR__ . '/../src/Service/ApiRequestCoordinator.php';

    use Doctrine\DBAL\Connection;
    use Sec\Ip2Location\Service\ApiRequestCoordinator;

    function checkCoordinator(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new \RuntimeException('FAILED: ' . $message);
        }

        echo "PASS {$message}\n";
    }

    $state = new ApiRequestCoordinator(new Connection(), 'test-secret');
    for ($i = 0; $i < 30; ++$i) {
        checkCoordinator($state->reserve(''), 'anonymous reservation ' . ($i + 1));
    }
    checkCoordinator(!$state->reserve(''), 'anonymous budget stops at 30 requests');
    $status = $state->status('');
    checkCoordinator($status['available'] === true && $status['active'] && $status['reason'] === 'anonymous_daily_limit'
        && $status['dailyLimit'] === 30 && $status['usedToday'] === 30, 'local quota lock and status');

    $status = $state->reset('');
    checkCoordinator(!$status['active'] && $status['usedToday'] === 30, 'manual reset preserves quota usage');
    checkCoordinator($state->reserve(''), 'manual reset allows one extra anonymous probe');
    checkCoordinator(!$state->reserve(''), 'probe cannot be repeated without another reset');

    $state->lock('my-key', 'configuration_error', 403, 'ERR_FORBIDDEN_INVALID_API_KEY', null);
    checkCoordinator($state->status('my-key')['active']
        && $state->status('my-key')['expiresAt'] === null, 'invalid key lock is indefinite');
    checkCoordinator($state->status('other-key')['active'] === false, 'new API key has a different lock');
    $state->reset('my-key');
    checkCoordinator($state->status('my-key')['active'] === false, 'admin can clear a key lock');

    for ($i = 0; $i < 35; ++$i) {
        checkCoordinator($state->reserve('my-key'), 'keyed reservation ' . ($i + 1));
    }
    $state->updateProviderQuota('my-key', '0', '1766620800');
    checkCoordinator($state->status('my-key')['providerRemaining'] === 0, 'keyed provider quota metadata is saved');
    checkCoordinator($state->reserve('my-key'), 'keyed quota of zero does not disable purchased credits');

    $now = (int) (floor(time() / 86400) * 86400);
    checkCoordinator($state->retryAt('120', $now) === $now + 120, 'numeric Retry-After');
    checkCoordinator($state->retryAt(null, $now) === $now + 86400, 'missing Retry-After uses midnight UTC');
    checkCoordinator($state->retryAt(gmdate('D, d M Y H:i:s', $now + 3600) . ' GMT', $now)
        === $now + 3600, 'HTTP date Retry-After');

    $state->saveSharedFlightResult('8.8.8.8', '', [
        'coordinates' => ['latitude' => 52.52, 'longitude' => 13.405],
        'apiResponse' => ['ip' => '8.8.8.8'],
        'httpStatus' => 200,
        'error' => null,
    ]);
    $shared = $state->sharedFlightResult('8.8.8.8', '');
    checkCoordinator($shared['coordinates']['latitude'] === 52.52 && !isset($shared['apiResponse']),
        'shared short-term flight result omits raw IP response');
    checkCoordinator($state->sharedFlightResult('8.8.8.8', 'different-key') === null,
        'shared results are separated by access');

    $lockName = $state->acquireFlight('8.8.8.8', '', 3.5);
    checkCoordinator(is_string($lockName) && !$state->acquireFlight('8.8.8.8', '', 3.5),
        'same IP cannot acquire a second flight lock');
    $state->releaseFlight($lockName);
    checkCoordinator($state->acquireFlight('8.8.8.8', '', 3.5) !== null, 'flight lock is released');

    echo "API coordination tests passed.\n";
}
