<?php declare(strict_types=1);

namespace Sec\Ip2Location\Service;

final class MultipleLocationMatcher
{
    public const MAX_LOCATIONS = 15;

    /**
     * @param array{latitude: float, longitude: float}|null $coordinates
     * @param array<int, array{latitude: float, longitude: float, radius: float, mode: string}> $locations
     * @return array{matched: bool, selected: list<int>, distances: array<int, float|null>, mode: string}
     */
    public function select(?array $coordinates, array $locations, string $mode, GeoLocator $locator): array
    {
        $mode = \in_array($mode, ['all', 'nearest', 'first'], true) ? $mode : 'all';
        $matches = [];
        $distances = [];

        foreach ($locations as $index => $location) {
            $distance = $locator->distanceKm($coordinates, $location['latitude'], $location['longitude']);
            $distances[$index] = $distance;

            if ($distance !== null && $location['radius'] > 0 && $distance <= $location['radius']) {
                $matches[] = ['index' => $index, 'distance' => $distance];
            }
        }

        if ($matches === []) {
            return ['matched' => false, 'selected' => [], 'distances' => $distances, 'mode' => $mode];
        }

        if ($mode === 'nearest') {
            usort($matches, static fn (array $a, array $b): int => ($a['distance'] <=> $b['distance']) ?: ($a['index'] <=> $b['index']));
            $matches = [reset($matches)];
        } elseif ($mode === 'first') {
            $matches = [reset($matches)];
        }

        // The visibility mode is evaluated separately: a matched location set to
        // "hide" must not accidentally trigger the outside fallback.
        return [
            'matched' => true,
            'selected' => array_values(array_map(static fn (array $item): int => $item['index'], $matches)),
            'distances' => $distances,
            'mode' => $mode,
        ];
    }
}
