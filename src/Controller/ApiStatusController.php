<?php declare(strict_types=1);

namespace Sec\Ip2Location\Controller;

use Sec\Ip2Location\Service\ApiRequestCoordinator;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route(defaults: ['_routeScope' => ['api']])]
class ApiStatusController
{
    public function __construct(
        private readonly ApiRequestCoordinator $coordinator,
        private readonly SystemConfigService $systemConfig
    ) {
    }

    #[Route(
        path: '/api/_action/sec-ip2location/api-status',
        name: 'api.action.sec-ip2location.api-status',
        defaults: ['_acl' => ['system_config:read']],
        methods: ['GET']
    )]
    public function status(): JsonResponse
    {
        try {
            return new JsonResponse($this->coordinator->status($this->apiKey()));
        } catch (\Throwable) {
            // Never disclose SQL details or credentials through the Admin API.
            // A missing migration or unavailable database must not be reported
            // as an unrestricted/healthy API access.
            return new JsonResponse([
                'available' => false,
                'active' => false,
                'reason' => 'state_unavailable',
            ]);
        }
    }

    #[Route(
        path: '/api/_action/sec-ip2location/api-status/reset',
        name: 'api.action.sec-ip2location.api-status.reset',
        defaults: ['_acl' => ['system_config:update']],
        methods: ['POST']
    )]
    public function reset(): JsonResponse
    {
        try {
            return new JsonResponse($this->coordinator->reset($this->apiKey()));
        } catch (\Throwable) {
            // The UI can display this failure without a silent success state.
            return new JsonResponse([
                'available' => false,
                'active' => false,
                'reason' => 'state_unavailable',
            ], 503);
        }
    }

    private function apiKey(): string
    {
        $value = $this->systemConfig->get('SecIp2Location.config.apiKey');

        return is_string($value) ? trim($value) : '';
    }
}
