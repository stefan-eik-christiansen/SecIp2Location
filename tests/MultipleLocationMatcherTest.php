<?php declare(strict_types=1);

require_once __DIR__ . '/../src/Service/GeoLocator.php';
require_once __DIR__ . '/../src/Service/MultipleLocationMatcher.php';

use Sec\Ip2Location\Service\GeoLocator;
use Sec\Ip2Location\Service\MultipleLocationMatcher;

$locator = (new ReflectionClass(GeoLocator::class))->newInstanceWithoutConstructor();
$matcher = new MultipleLocationMatcher();
$origin = ['latitude' => 53.0, 'longitude' => 10.0];
$locations = [
    1 => ['latitude' => 53.1, 'longitude' => 10.0, 'radius' => 30, 'mode' => 'show'],
    2 => ['latitude' => 53.02, 'longitude' => 10.0, 'radius' => 15, 'mode' => 'hide'],
    3 => ['latitude' => 52.0, 'longitude' => 10.0, 'radius' => 5, 'mode' => 'show'],
];

function check(bool $condition, string $test): void
{
    if (!$condition) {
        throw new RuntimeException('Failed: ' . $test);
    }
    echo 'PASS ' . $test . "\n";
}

$all = $matcher->select($origin, $locations, 'all', $locator);
check($all['matched'] && $all['selected'] === [1, 2], 'all: selects every matching location');
$nearest = $matcher->select($origin, $locations, 'nearest', $locator);
check($nearest['selected'] === [2], 'nearest: selects the closest matching location, even when hidden');
$first = $matcher->select($origin, $locations, 'first', $locator);
check($first['selected'] === [1], 'first: chooses CMS order');
$unknown = $matcher->select(null, $locations, 'all', $locator);
check(!$unknown['matched'] && $unknown['selected'] === [], 'unknown IP returns outside');
$outside = $matcher->select(['latitude' => 47.0, 'longitude' => 10.0], $locations, 'all', $locator);
check(!$outside['matched'] && $outside['selected'] === [], 'no matching radius returns outside');
$invalidMode = $matcher->select($origin, $locations, 'invalid', $locator);
check($invalidMode['mode'] === 'all' && $invalidMode['selected'] === [1, 2], 'unknown selection falls back to all');
$tie = [
    1 => ['latitude' => 53, 'longitude' => 10, 'radius' => 10, 'mode' => 'show'],
    2 => ['latitude' => 53, 'longitude' => 10, 'radius' => 10, 'mode' => 'show'],
];
check($matcher->select($origin, $tie, 'nearest', $locator)['selected'] === [1], 'equal distances: first location wins');
check($matcher->select($origin, array_slice($locations, 0, 1, true), 'all', $locator)['selected'] === [1], 'single location');
$many = array_fill(1, 15, ['latitude' => 53, 'longitude' => 10, 'radius' => 1, 'mode' => 'show']);
check(count($matcher->select($origin, $many, 'all', $locator)['selected']) === 15, '15 locations');
$zero = [1 => ['latitude' => 53, 'longitude' => 10, 'radius' => 0, 'mode' => 'show']];
check(!$matcher->select($origin, $zero, 'all', $locator)['matched'], 'zero radius does not match');
