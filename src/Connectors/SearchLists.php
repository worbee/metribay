<?php

declare(strict_types=1);

namespace Metribay\Core\Connectors;

use Metribay\Core\Support\CountryCodes;

/** Top pages, countries and devices of a search engine: names normalized like the audience breakdowns, then ranked. */
final class SearchLists
{
    public const DIMENSIONS = ['page', 'country', 'device'];

    /** Items kept per dimension and window. */
    public const LIMIT = 100;

    /** Rows read from the window before, only to compare the current items with it. */
    public const PREVIOUS_LIMIT = 1000;

    /** The stored name of a provider's item, or null when it cannot be stored (an address over 1,000 characters). */
    public static function item(string $dimension, string $name): ?string
    {
        $name = trim($name);

        return match ($dimension) {
            'country' => Breakdowns::country(CountryCodes::alpha2($name) ?? $name),
            'device' => Breakdowns::device($name),
            default => $name === '' || mb_strlen($name) > 1000 || preg_match('/[\x00-\x1F\x7F]/', $name) === 1 ? null : $name,
        };
    }

    /**
     * Items with their names normalized. Items that share a name become one: counts add up and the position is
     * weighted by impressions. Most clicks first.
     *
     * @param  list<array{item: string, clicks: float, impressions: float, position: float|null}>  $rows
     * @return array<string, array{clicks: float, impressions: float, position: float|null}>
     */
    public static function totals(string $dimension, array $rows): array
    {
        $totals = [];
        foreach ($rows as $row) {
            $item = self::item($dimension, $row['item']);
            if ($item === null) {
                continue;
            }
            $total = $totals[$item] ?? ['clicks' => 0.0, 'impressions' => 0.0, 'weight' => 0.0, 'sum' => 0.0];
            $total['clicks'] += $row['clicks'];
            $total['impressions'] += $row['impressions'];
            if ($row['position'] !== null) {
                $total['weight'] += $row['impressions'];
                $total['sum'] += $row['position'] * $row['impressions'];
            }
            $totals[$item] = $total;
        }
        uasort($totals, fn (array $a, array $b): int => [$b['clicks'], $b['impressions']] <=> [$a['clicks'], $a['impressions']]);

        return array_map(fn (array $total): array => ['clicks' => $total['clicks'], 'impressions' => $total['impressions'],
            'position' => $total['weight'] > 0 ? $total['sum'] / $total['weight'] : null], $totals);
    }
}
