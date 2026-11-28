<?php declare(strict_types=1);

namespace Sec\Ip2Location\Framework\Cookie;

use Shopware\Core\System\SystemConfig\SystemConfigService;
use Shopware\Storefront\Framework\Cookie\CookieProviderInterface;

class Ip2LocationCookieProvider implements CookieProviderInterface
{
    public const CONSENT_COOKIE = 'sec-ip2location-consent';

    public function __construct(
        private readonly CookieProviderInterface $inner,
        private readonly SystemConfigService $systemConfig
    ) {
    }

    /** @return array<string|int, mixed> */
    public function getCookieGroups(): array
    {
        $groups = $this->inner->getCookieGroups();

        // A missing setting (e.g. after upgrading from 1.0.5) means opt-in REQUIRED.
        if ($this->systemConfig->get('SecIp2Location.config.consentRequired') === false
            || $this->systemConfig->get('SecIp2Location.config.enabled') === false) {
            return $groups;
        }

        $groups[] = [
            'snippet_name' => 'secIp2Location.cookie.name',
            'snippet_description' => 'secIp2Location.cookie.description',
            'cookie' => self::CONSENT_COOKIE,
            'value' => '1',
            'expiration' => '30',
        ];

        return $groups;
    }
}
