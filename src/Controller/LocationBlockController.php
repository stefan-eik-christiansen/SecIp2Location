<?php declare(strict_types=1);

namespace Sec\Ip2Location\Controller;

use Sec\Ip2Location\Framework\Cookie\Ip2LocationCookieProvider;
use Sec\Ip2Location\Service\GeoLocator;
use Sec\Ip2Location\Service\MultipleLocationMatcher;
use Shopware\Core\Content\Cms\Aggregate\CmsBlock\CmsBlockEntity;
use Shopware\Core\Content\Cms\Aggregate\CmsSection\CmsSectionEntity;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotCollection;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotEntity;
use Shopware\Core\Content\Cms\CmsPageCollection;
use Shopware\Core\Content\Cms\CmsPageEntity;
use Shopware\Core\Content\Cms\DataResolver\CmsSlotsDataResolver;
use Shopware\Core\Content\Cms\DataResolver\ResolverContext\ResolverContext;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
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
    /** @param EntityRepository<CmsPageCollection> $cmsPageRepository */
    public function __construct(
        private readonly EntityRepository $cmsPageRepository,
        private readonly CmsSlotsDataResolver $cmsSlotsDataResolver,
        private readonly GeoLocator $geoLocator,
        private readonly MultipleLocationMatcher $matcher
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

        // Read CMS structure without resolving every element on the page.
        // Only the chosen slot(s) are enriched after the location decision.
        $criteria = new Criteria([$pageId]);
        $criteria->addAssociation('sections.blocks.slots');
        $pages = $this->cmsPageRepository->search($criteria, $context->getContext());
        $page = $pages->getEntities()->first();
        if (!$page instanceof CmsPageEntity) {
            return $this->uncached('');
        }

        foreach ($page->getSections() ?? [] as $section) {
            foreach ($section->getBlocks() ?? [] as $block) {
                if ($block->getId() !== $blockId) {
                    continue;
                }

                // Match Shopware's CMS page loader: translated slot config may be
                // stored separately when the primary config is null.
                foreach ($block->getSlots() ?? [] as $slot) {
                    if ($slot->getConfig() === null && $slot->getTranslation('config') !== null) {
                        $slot->setConfig($slot->getTranslation('config'));
                    }
                }

                if ($block->getType() === 'sec-ip2location') {
                    return $this->renderSingle($request, $context, $page, $section, $block);
                }

                if ($block->getType() === 'sec-ip2location-multiple') {
                    return $this->renderMultiple($request, $context, $page, $section, $block);
                }

                return $this->uncached('');
            }
        }

        return $this->uncached('');
    }

    private function renderSingle(
        Request $request,
        SalesChannelContext $context,
        CmsPageEntity $page,
        CmsSectionEntity $section,
        CmsBlockEntity $block
    ): Response {
        $settings = $block->getSlots()?->getSlot('settings');
        if ($settings === null || $settings->getType() !== 'sec-ip2location-settings') {
            return $this->uncached('');
        }

        $config = $settings->getConfig() ?? [];
        $latitude = $this->number($config, 'latitude', 0.0);
        $longitude = $this->number($config, 'longitude', 0.0);
        $radius = $this->number($config, 'radius', 25.0);
        $lookup = $this->lookup($request);
        $distance = $this->geoLocator->distanceKm($lookup['coordinates'], $latitude, $longitude);
        $inside = $distance !== null && $radius > 0 && $distance <= $radius;
        $mode = $this->choice($config, $inside ? 'insideMode' : 'outsideMode');
        // Provider failures always deliver the outside fallback when available,
        // even when the ordinary outside behaviour is set to hide.
        if (!$inside && $this->geoLocator->shouldForceOutsideContent($lookup)) {
            $mode = 'show';
        }

        $debug = null;
        if ($this->geoLocator->isDebugEnabled()) {
            $debug = $this->baseDebug($request, $lookup) + [
                'distanceKm' => $distance,
                'center' => ['latitude' => $latitude, 'longitude' => $longitude],
                'radiusKm' => $radius,
                'inside' => $inside,
                'mode' => $mode,
            ];
        }

        if ($mode !== 'show') {
            return $this->respond('', $debug, $lookup['error']);
        }

        $slot = $block->getSlots()?->getSlot($inside ? 'inside' : 'outside');
        if (!$this->isRenderableSlot($slot)) {
            return $this->respond('', $debug, $lookup['error']);
        }

        return $this->respond(
            $this->renderSelectedSlots($request, $context, $page, $section, $block, [$slot]),
            $debug,
            $lookup['error']
        );
    }

    private function renderMultiple(
        Request $request,
        SalesChannelContext $context,
        CmsPageEntity $page,
        CmsSectionEntity $section,
        CmsBlockEntity $block
    ): Response {
        $settings = $block->getSlots()?->getSlot('settings');
        if ($settings === null || $settings->getType() !== 'sec-ip2location-multiple-settings') {
            return $this->uncached('');
        }

        $config = $settings->getConfig() ?? [];
        $count = max(1, min(MultipleLocationMatcher::MAX_LOCATIONS, (int) $this->number($config, 'locationCount', 1)));
        $mode = $this->stringChoice($config, 'matchMode', ['all', 'nearest', 'first'], 'all');
        $locations = [];

        for ($index = 1; $index <= $count; ++$index) {
            $slot = $block->getSlots()?->getSlot('location-settings-' . $index);
            $entry = $slot?->getConfig() ?? [];
            $locations[$index] = [
                'latitude' => $this->number($entry, 'latitude', 0.0),
                'longitude' => $this->number($entry, 'longitude', 0.0),
                'radius' => $this->number($entry, 'radius', 25.0),
                'mode' => $this->choice($entry, 'insideMode'),
            ];
        }

        $lookup = $this->lookup($request);
        $match = $this->matcher->select($lookup['coordinates'], $locations, $mode, $this->geoLocator);
        $selectedSlots = [];
        $selectedIndexes = $match['selected'];
        $outside = !$match['matched'];
        $outsideMode = $this->choice($config, 'outsideMode');
        if ($outside && $this->geoLocator->shouldForceOutsideContent($lookup)) {
            $outsideMode = 'show';
        }

        if ($outside) {
            if ($outsideMode === 'show') {
                $slot = $block->getSlots()?->getSlot('outside');
                if ($this->isRenderableSlot($slot)) {
                    $selectedSlots[] = $slot;
                }
            }
        } else {
            // Deliberately do not fall back to outside when a matching location is hidden.
            // Restore CMS order after the nearest-location calculation if necessary.
            sort($selectedIndexes, SORT_NUMERIC);
            foreach ($selectedIndexes as $index) {
                if ($locations[$index]['mode'] !== 'show') {
                    continue;
                }
                $slot = $block->getSlots()?->getSlot('inside-' . $index);
                if ($this->isRenderableSlot($slot)) {
                    $selectedSlots[] = $slot;
                }
            }
        }

        $debug = null;
        if ($this->geoLocator->isDebugEnabled()) {
            $diagnostics = [];
            foreach ($locations as $index => $location) {
                $distance = $match['distances'][$index];
                $diagnostics[] = [
                    'index' => $index,
                    'center' => ['latitude' => $location['latitude'], 'longitude' => $location['longitude']],
                    'radiusKm' => $location['radius'],
                    'distanceKm' => $distance,
                    'matched' => $distance !== null && $location['radius'] > 0 && $distance <= $location['radius'],
                    'selected' => in_array($index, $selectedIndexes, true),
                    'mode' => $location['mode'],
                ];
            }

            $debug = $this->baseDebug($request, $lookup) + [
                'blockType' => 'multiple',
                'matchMode' => $match['mode'],
                'outside' => $outside,
                'outsideMode' => $outsideMode,
                'selectedLocations' => $selectedIndexes,
                'locations' => $diagnostics,
            ];
        }

        if ($selectedSlots === []) {
            return $this->respond('', $debug, $lookup['error']);
        }

        return $this->respond(
            $this->renderSelectedSlots($request, $context, $page, $section, $block, $selectedSlots),
            $debug,
            $lookup['error']
        );
    }

    /**
     * Resolve only the content that is actually delivered, not 15 hidden locations or
     * the remaining CMS page. The CMS resolver also handles text sanitizing and media.
     *
     * @param list<CmsSlotEntity> $slots
     */
    private function renderSelectedSlots(
        Request $request,
        SalesChannelContext $context,
        CmsPageEntity $page,
        CmsSectionEntity $section,
        CmsBlockEntity $block,
        array $slots
    ): string {
        $collection = new CmsSlotCollection();
        foreach ($slots as $slot) {
            $collection->add($slot);
        }

        $resolved = $this->cmsSlotsDataResolver->resolve($collection, new ResolverContext($context, $request));
        $html = '';
        foreach ($slots as $slot) {
            $element = $resolved->getSlot($slot->getSlot());
            if (!$this->isRenderableSlot($element)) {
                continue;
            }

            $content = $this->renderView('@Storefront/storefront/element/cms-element-' . $element->getType() . '.html.twig', [
                'element' => $element,
                'block' => $block,
                'section' => $section,
                'cmsPage' => $page,
                'context' => $context,
            ]);
            $html .= $content;
        }

        return $html;
    }

    private function isRenderableSlot(?CmsSlotEntity $slot): bool
    {
        return $slot !== null && (bool) preg_match('/^[a-z][a-z0-9-]*$/', $slot->getType());
    }

    /** @return array<string, mixed> */
    private function lookup(Request $request): array
    {
        // Server-side opt-in is the final gate even if JS or a custom HTTP client
        // calls the endpoint directly.
        if ($this->geoLocator->isConsentRequired()
            && $request->cookies->get(Ip2LocationCookieProvider::CONSENT_COOKIE) !== '1') {
            return $this->geoLocator->skippedLookup('consent_missing');
        }

        return $this->geoLocator->lookupForVisitor($request->getClientIp());
    }

    /** @param array<string, mixed> $lookup
     *  @return array<string, mixed>
     */
    private function baseDebug(Request $request, array $lookup): array
    {
        return [
            'apiResponse' => $lookup['apiResponse'],
            'ipSource' => $lookup['ipSource'] ?? 'not_requested',
            'consentRequired' => $this->geoLocator->isConsentRequired(),
            'consentPresent' => $request->cookies->get(Ip2LocationCookieProvider::CONSENT_COOKIE) === '1',
            'provider' => $lookup['provider'],
            'endpoint' => 'de.ipapi.is',
            'cached' => $lookup['cacheHit'],
            'httpStatus' => $lookup['httpStatus'],
            'error' => $lookup['error'],
            'errorCode' => $lookup['errorCode'] ?? null,
            'lockReason' => $lookup['lockReason'] ?? null,
            'lockUntil' => $lookup['lockUntil'] ?? null,
            'cacheExpiresAt' => $lookup['cacheExpiresAt'] ?? null,
            'cacheRemainingSeconds' => isset($lookup['cacheExpiresAt'])
                ? max(0, (int) $lookup['cacheExpiresAt'] - time()) : null,
            'lockRemainingSeconds' => isset($lookup['lockUntil'])
                ? max(0, (int) $lookup['lockUntil'] - time()) : null,
        ];
    }

    /** @param array<string, mixed> $config */
    private function number(array $config, string $name, float $default): float
    {
        $value = $config[$name]['value'] ?? $default;
        return is_numeric($value) && is_finite((float) $value) ? (float) $value : $default;
    }

    /** @param array<string, mixed> $config */
    private function choice(array $config, string $name): string
    {
        return ($config[$name]['value'] ?? 'show') === 'hide' ? 'hide' : 'show';
    }

    /**
     * @param array<string, mixed> $config
     * @param list<string> $valid
     */
    private function stringChoice(array $config, string $name, array $valid, string $default): string
    {
        $value = $config[$name]['value'] ?? $default;
        return is_string($value) && in_array($value, $valid, true) ? $value : $default;
    }

    /** @param array<string, mixed>|null $debug */
    private function respond(string $html, ?array $debug, ?string $error = null): Response
    {
        $headers = $this->responseHeaders();
        if ($error !== null) {
            // Short non-personal diagnostic shared by both CMS block types.
            $headers['X-Sec-Ip2Location-Status'] = $error;
        }

        if ($debug === null) {
            return new Response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8'] + $headers);
        }

        return new JsonResponse(['html' => $html, 'debug' => $debug], 200, $headers);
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
