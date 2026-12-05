<?php

namespace Metribay\Core\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Metribay\Core\Http\Middleware\DemoMode;
use Metribay\Core\Metrics\ProjectLayout;
use Metribay\Core\Models\User;

/**
 * Display preferences stored on the user account, so they follow a person across devices: colour theme, number
 * format, overview spacing, cards or table on the project index, and folded project groups. Everything else about
 * a layout is shared with the workspace. The public demo keeps the index layout in the session instead.
 */
final class UserPreferences
{
    /** Allowed values per preference; the first is the default. */
    public const CHOICES = [
        'theme' => ['system', 'light', 'dark'],
        'numbers' => ['full', 'compact'],
        'density' => ['comfortable', 'compact'],
        'layout' => ['auto', 'cards', 'table'],
    ];

    /** Most projects a person can have folded groups for; the oldest entries leave first. */
    public const MAX_FOLDED_PROJECTS = 200;

    private const SESSION_KEY = 'metribay.preferences';

    /** One preference, or its default when unset or no longer allowed. */
    public static function get(?Authenticatable $user, string $key): string
    {
        $choices = self::CHOICES[$key] ?? throw new \InvalidArgumentException('Unknown preference.');
        $value = self::stored($user)[$key] ?? null;

        return is_string($value) && in_array($value, $choices, true) ? $value : $choices[0];
    }

    /**
     * Every scalar preference, defaults filled in, plus which ones were chosen.
     *
     * @return array{values: array<string, string>, chosen: list<string>}
     */
    public static function all(?Authenticatable $user): array
    {
        $stored = self::stored($user);
        $values = [];
        foreach (array_keys(self::CHOICES) as $key) {
            $values[$key] = self::get($user, $key);
        }

        return ['values' => $values, 'chosen' => array_values(array_filter(array_keys(self::CHOICES), fn (string $key): bool => isset($stored[$key])))];
    }

    public static function set(?Authenticatable $user, string $key, string $value): void
    {
        if (! in_array($value, self::CHOICES[$key] ?? [], true)) {
            throw new \InvalidArgumentException('Unknown preference value.');
        }
        self::write($user, fn (array $stored): array => [...$stored, $key => $value]);
    }

    /**
     * Folded group keys for one project, in group order.
     *
     * @return list<string>
     */
    public static function folded(?Authenticatable $user, int $projectId): array
    {
        $groups = self::stored($user)['folded'][(string) $projectId] ?? [];

        return is_array($groups) ? self::groups($groups) : [];
    }

    /** @param list<mixed> $groups */
    public static function setFolded(?Authenticatable $user, int $projectId, array $groups): void
    {
        $groups = self::groups($groups);
        self::write($user, function (array $stored) use ($projectId, $groups): array {
            $folded = is_array($stored['folded'] ?? null) ? $stored['folded'] : [];
            unset($folded[(string) $projectId]);
            if ($groups !== []) {
                $folded[(string) $projectId] = $groups;
            }
            $stored['folded'] = array_slice($folded, -self::MAX_FOLDED_PROJECTS, null, true);
            if ($stored['folded'] === []) {
                unset($stored['folded']);
            }

            return $stored;
        });
    }

    /**
     * Known group keys only, in page order. A host section key (such as Cloud's SEO) passes when it is a plain key.
     *
     * @param  array<mixed>  $groups
     * @return list<string>
     */
    private static function groups(array $groups): array
    {
        $keys = array_values(array_unique(array_filter($groups, fn (mixed $key): bool => is_string($key) && preg_match('/^[a-z][a-z0-9_]{0,39}$/', $key) === 1)));
        $order = array_flip(array_keys(ProjectLayout::GROUPS));
        usort($keys, fn (string $a, string $b): int => ($order[$a] ?? PHP_INT_MAX) <=> ($order[$b] ?? PHP_INT_MAX) ?: strcmp($a, $b));

        return array_slice($keys, 0, 40);
    }

    /** @return array<string, mixed> */
    private static function stored(?Authenticatable $user): array
    {
        if (DemoMode::enabled()) {
            $session = request()->hasSession() ? request()->session()->get(self::SESSION_KEY, []) : [];

            return is_array($session) ? $session : [];
        }
        if (! $user instanceof User) {
            return [];
        }
        $stored = $user->preferences;

        return is_array($stored) ? $stored : [];
    }

    /** @param callable(array<string, mixed>): array<string, mixed> $change */
    private static function write(?Authenticatable $user, callable $change): void
    {
        if (DemoMode::enabled()) {
            if (request()->hasSession()) {
                request()->session()->put(self::SESSION_KEY, $change(self::stored($user)));
            }

            return;
        }
        if (! $user instanceof User) {
            return;
        }
        $user->forceFill(['preferences' => $change(self::stored($user))])->save();
    }
}
