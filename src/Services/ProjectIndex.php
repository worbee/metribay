<?php

namespace Metribay\Core\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Metribay\Core\Models\Project;
use Metribay\Core\Models\Workspace;

/**
 * The project index: cards for a few projects, a table for more, the order editors give the projects and which
 * metrics each card and the table show. Order, card metrics and columns are shared with the workspace and stored
 * only when someone changes them; cards or table is the viewer's own choice. See docs/PROJECT_INDEX.md.
 */
final class ProjectIndex
{
    /** Up to this many projects open on cards; more open on the table. */
    public const CARDS_UP_TO = 3;

    /** Metric boxes a card shows by default. */
    public const CARD_METRICS = 9;

    /** Most metric columns the table shows. */
    public const MAX_COLUMNS = 6;

    /** Overview columns and their labels (translation keys). */
    public const LABELS = ['traffic' => 'Visits', 'followers' => 'Followers', 'search' => 'Search clicks', 'development' => 'Commits · PRs', 'issues' => 'Open issues', 'downloads' => 'Downloads', 'release_downloads' => 'Release downloads', 'content' => 'Items published', 'new_urls' => 'New URLs detected', 'published_urls' => 'Published URLs', 'uptime' => 'Uptime · 24h', 'speed' => 'Page speed · lowest', 'revenue' => 'Paddle net revenue', 'stripe_revenue' => 'Stripe net revenue', 'store_revenue' => 'Store revenue'];

    /**
     * Translated labels, keyed by column.
     *
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return array_map(fn (string $label): string => __($label), self::LABELS);
    }

    /** "cards" or "table" for this viewer and number of projects. */
    public static function layout(?Authenticatable $user, int $projects): string
    {
        $chosen = UserPreferences::get($user, 'layout');

        return $chosen === 'auto' ? ($projects <= self::CARDS_UP_TO ? 'cards' : 'table') : $chosen;
    }

    /**
     * Projects in the order editors gave them; by name until someone moves one.
     *
     * @param  list<array<string, mixed>>  $projects  Overview projects, already by name.
     * @param  array<int, int|null>  $positions  Stored position by project id.
     * @return list<array<string, mixed>>
     */
    public static function ordered(array $projects, array $positions): array
    {
        $byName = fn (array $a, array $b): int => strnatcasecmp($a['name'], $b['name']) ?: $a['id'] <=> $b['id'];
        usort($projects, function (array $a, array $b) use ($positions, $byName): int {
            $left = $positions[$a['id']] ?? null;
            $right = $positions[$b['id']] ?? null;
            if ($left === null || $right === null) {
                // A project added after the order was set comes last, until someone moves it.
                return ($left === null) <=> ($right === null) ?: $byName($a, $b);
            }

            return $left <=> $right ?: $byName($a, $b);
        });

        return $projects;
    }

    /**
     * Moves one active project up (-1) or down (+1) and stores the whole order, so it stays as editors left it.
     *
     * @param  list<int>  $order  Active project ids as the index shows them.
     */
    public static function move(array $order, int $projectId, int $by): void
    {
        $index = array_search($projectId, $order, true);
        if ($index === false || ! in_array($by, [-1, 1], true) || ! isset($order[$index + $by])) {
            return;
        }
        [$order[$index], $order[$index + $by]] = [$order[$index + $by], $order[$index]];
        DB::transaction(function () use ($order): void {
            foreach (array_values($order) as $position => $id) {
                Project::query()->whereKey($id)->update(['position' => $position + 1]);
            }
        });
    }

    /**
     * Overview columns a project's data sources report, whatever the period holds.
     *
     * @return list<string>
     */
    public static function reported(Project $project): array
    {
        $keys = $project->sources->flatMap(fn ($source): array => ProviderCatalog::metricKeys($source->kind, $source->config ?? []))->unique()->all();

        return array_keys(array_filter(DashboardData::CATEGORIES, fn (string $key): bool => in_array($key, $keys, true)));
    }

    /**
     * Metric columns of the table: the workspace's choice, or the first six columns any project has.
     *
     * @param  list<string>  $present  Columns at least one project reports, in overview order.
     * @return list<string>
     */
    public static function columns(Workspace $workspace, array $present): array
    {
        $stored = self::known($workspace->overview_columns);

        return $stored !== null ? array_slice($stored, 0, self::MAX_COLUMNS) : array_slice($present, 0, self::MAX_COLUMNS);
    }

    /**
     * Metric boxes on a project's card: the project's choice, or the first nine it reports.
     *
     * @param  array<string, mixed>|null  $display  The project's stored display settings.
     * @param  array<string, mixed>  $summary  The project's summary, keyed by column.
     * @return list<string>
     */
    public static function cardMetrics(?array $display, array $summary): array
    {
        $stored = self::known($display['cards'] ?? null);

        return $stored !== null ? array_values(array_filter($stored, fn (string $column): bool => isset($summary[$column]))) : array_slice(array_keys(array_intersect_key(self::LABELS, $summary)), 0, self::CARD_METRICS);
    }

    /**
     * A list with one item moved, removed or added. Returns null when nothing changes.
     *
     * @param  list<string>  $list
     * @return list<string>|null
     */
    public static function edit(array $list, string $action, string $column, int $limit = PHP_INT_MAX): ?array
    {
        if (! isset(self::LABELS[$column])) {
            return null;
        }
        $index = array_search($column, $list, true);
        switch ($action) {
            case 'left':
            case 'right':
                $to = $index === false ? false : $index + ($action === 'left' ? -1 : 1);
                if ($to === false || ! isset($list[$to])) {
                    return null;
                }
                [$list[$index], $list[$to]] = [$list[$to], $list[$index]];

                return $list;
            case 'remove':
                return $index === false ? null : array_values(array_diff($list, [$column]));
            case 'add':
                return $index !== false || count($list) >= $limit ? null : [...$list, $column];
        }

        return null;
    }

    /**
     * Known column keys in stored order, or null when nothing was chosen.
     *
     * @return list<string>|null
     */
    private static function known(mixed $stored): ?array
    {
        if (! is_array($stored)) {
            return null;
        }

        return array_values(array_unique(array_filter($stored, fn (mixed $column): bool => is_string($column) && isset(self::LABELS[$column]))));
    }
}
