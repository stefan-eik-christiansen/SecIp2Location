<?php declare(strict_types=1);

namespace Sec\Ip2Location\Controller;

use Sec\Ip2Location\Service\GeoLocator;
use Sec\Ip2Location\Framework\Cookie\Ip2LocationCookieProvider;
use Shopware\Core\Content\Cms\CmsPageEntity;
use Shopware\Core\Content\Cms\SalesChannel\SalesChannelCmsPageLoader;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Storefront\Controller\StorefrontController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route(defaults: ['_routeScope' => ['storefront']])]
class LocationBlockController extends StorefrontController
{
    public function __construct(
        private readonly SalesChannelCmsPageLoader $cmsLoader,
        private readonly GeoLocator $geoLocator
    ) {
    }

    #[Route(path: '/sec/ip2location/render', name: 'frontend.sec.ip2location.render', methods: ['POST'], defaults: ['XmlHttpRequest' => true, '_httpCache' => false])]
    public function renderLocationBlock(Request $request, SalesChannelContext $context): Response
    {
        $pageId = $request->request->get('pageId');
        $blockId = $request->request->get('blockId');
        if (!is_string($pageId) || !Uuid::isValid($pageId) || !is_string($blockId) || !Uuid::isValid($blockId)) {
            return $this->uncached('');
        }

        // Resolve slots with Shopware's regular CMS resolver, including configured media and data.
        $criteria = new Criteria([$pageId]);
        $pages = $this->cmsLoader->load($request, $criteria, $context);
        $page = $pages->getEntities()->first();
        if (!$page instanceof CmsPageEntity) {
            return $this->uncached('');
        }

        foreach ($page->getSections() ?? [] as $section) {
            foreach ($section->getBlocks() ?? [] as $block) {
                if ($block->getId() !== $blockId || $block->getType() !== 'sec-ip2location') {
                    continue;
                }

                $settings = $block->getSlots()?->getSlot('settings');
                if ($settings === null || $settings->getType() !== 'sec-ip2location-settings') {
                    return $this->uncached('');
                }

                $config = $settings->getConfig() ?? [];
                $latitude = $this->number($config, 'latitude', 0.0);
                $longitude = $this->number($config, 'longitude', 0.0);
                $radius = $this->number($config, 'radius', 25.0);
                // Strict server-side consent gate: no third-party HTTP request without opt-in.
                $lookup = $this->geoLocator->isConsentRequired()
                    && $request->cookies->get(Ip2LocationCookieProvider::CONSENT_COOKIE) !== '1'
                    ? $this->geoLocator->skippedLookup('consent_missing')
                    : $this->geoLocator->lookupForVisitor($request->getClientIp());
                $distance = $this->geoLocator->distanceKm($lookup['coordinates'], $latitude, $longitude);
                $inside = $distance !== null && $radius > 0 && $distance <= $radius;
                $mode = $this->choice($config, $inside ? 'insideMode' : 'outsideMode');

                $debug = null;
                if ($this->geoLocator->isDebugEnabled()) {
                    $debug = [
                        'apiResponse' => $lookup['apiResponse'],
                        'ipSource' => $lookup['ipSource'] ?? 'not_requested',
                        'consentRequired' => $this->geoLocator->isConsentRequired(),
                        'consentPresent' => $request->cookies->get(Ip2LocationCookieProvider::CONSENT_COOKIE) === '1',
                        'distanceKm' => $distance,
                        'center' => ['latitude' => $latitude, 'longitude' => $longitude],
                        'radiusKm' => $radius,
                        'inside' => $inside,
                        'mode' => $mode,
                        'provider' => $lookup['provider'],
                        'cached' => $lookup['cacheHit'],
                        'httpStatus' => $lookup['httpStatus'],
                        'error' => $lookup['error'],
                    ];
                }

                if ($mode !== 'show') {
                    return $this->respond('', $debug);
                }

                $slot = $block->getSlots()?->getSlot($inside ? 'inside' : 'outside');
                if ($slot === null || !preg_match('/^[a-z][a-z0-9-]*$/', $slot->getType())) {
                    return $this->respond('', $debug);
                }

                // Render only the selected slot; the other branch is never sent to the browser.
                $html = $this->renderView('@Storefront/storefront/element/cms-element-' . $slot->getType() . '.html.twig', [
                    'element' => $slot,
                    'block' => $block,
                    'section' => $section,
                    'cmsPage' => $page,
                    'context' => $context,
                ]);

                return $this->respond($html, $debug);
            }
        }

        return $this->uncached('');
    }

    /** @param array<string, mixed> $config */
    private function number(array $config, string $name, float $default): float
    {
        $value = $config[$name]['value'] ?? $default;
        return is_numeric($value) ? (float) $value : $default;
    }

    /** @param array<string, mixed> $config */
    private function choice(array $config, string $name): string
    {
        return ($config[$name]['value'] ?? 'show') === 'hide' ? 'hide' : 'show';
    }

    /** @param array<string, mixed>|null $debug */
    private function respond(string $html, ?array $debug): Response
    {
        if ($debug === null) {
            return $this->uncached($html);
        }

        return new JsonResponse(['html' => $html, 'debug' => $debug], 200, $this->responseHeaders());
    }

    private function uncached(string $html): Response
    {
        return new Response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8'] + $this->responseHeaders());
    }

    /** @return array<string, string> */
    private function responseHeaders(): array
    {
        return [
            'Cache-Control' => 'private, no-store, max-age=0',
            'Vary' => 'Cookie',
            'X-Content-Type-Options' => 'nosniff',
        ];
    }
}
