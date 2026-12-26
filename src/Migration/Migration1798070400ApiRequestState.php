<?php declare(strict_types=1);

namespace Sec\Ip2Location\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1798070400ApiRequestState extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1798070400;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `sec_ip2location_api_state` (
                `state_key` CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                `payload` LONGTEXT NOT NULL,
                `expires_at` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `created_at` DATETIME(3) NOT NULL,
                `updated_at` DATETIME(3) NOT NULL,
                PRIMARY KEY (`state_key`),
                INDEX `idx.sec_ip2location_api_state.expires_at` (`expires_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        SQL);
    }

    public function updateDestructive(Connection $connection): void
    {
    }
}
