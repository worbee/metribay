<?php

namespace Metribay\Core\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Route;
use Metribay\Core\Contracts\WorkspaceAccess;
use Metribay\Core\Models\Workspace;

/**
 * Resolves the host entries of config('metribay.navigation') for one menu.
 *
 * An entry is ['label', 'route', 'icon'?, 'workspace'?, 'ability'?, 'description'?, 'status_view'?, 'section'?]. Entries with
 * 'section' => 'help' belong to the help menu; the others to the workspace menu ('workspace' => true) or the account menu.
 */
final class Navigation
{
    public const WORKSPACE = 'workspace';

    public const ACCOUNT = 'account';

    public const HELP = 'help';

    /**
     * @return list<array{label: string, url: string, icon: string, description: ?string, status_view: ?string, current: bool}>
     */
    public static function items(string $menu, ?Workspace $workspace = null, ?Authenticatable $user = null): array
    {
        $items = [];
        foreach ((array) config('metribay.navigation', []) as $item) {
            if (! is_array($item) || empty($item['route']) || ! Route::has($item['route'])) {
                continue;
            }
            $isHelp = ($item['section'] ?? null) === self::HELP;
            $belongs = match ($menu) {
                self::HELP => $isHelp,
                self::WORKSPACE => ! $isHelp && ! empty($item['workspace']),
                default => ! $isHelp && empty($item['workspace']),
            };
            if (! $belongs) {
                continue;
            }
            $needsWorkspace = ! empty($item['workspace']);
            if ($needsWorkspace && $workspace === null) {
                continue;
            }
            if (! empty($item['ability']) && ($user === null || $workspace === null || ! app(WorkspaceAccess::class)->allows($user, $workspace, $item['ability']))) {
                continue;
            }
            $items[] = [
                'label' => __($item['label']),
                'url' => $needsWorkspace ? route($item['route'], $workspace->slug) : route($item['route']),
                'icon' => $item['icon'] ?? 'layers',
                'description' => isset($item['description']) ? __($item['description']) : null,
                'status_view' => $item['status_view'] ?? null,
                'current' => request()->routeIs($item['route']),
            ];
        }

        return $items;
    }
}
