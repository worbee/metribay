<?php

namespace Metribay\Core\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Metribay\Core\Contracts\WorkspaceAccess;
use Metribay\Core\Metrics\ProjectLayout;
use Metribay\Core\Metrics\ProjectViews;
use Metribay\Core\Models\Project;
use Metribay\Core\Models\ProjectView;
use Metribay\Core\Services\WorkspaceContext;

/**
 * Saved project views, shared with everyone who can open the project. Editors save, rename and remove them; the list
 * is replaced as a whole, so the last change wins. Views an editor saved in a browser before views moved to the
 * project can be kept once: names the project already has are left out.
 */
class ProjectViewController
{
    /** Replaces the project's saved views. */
    public function update(Request $request): JsonResponse
    {
        $project = $this->project($request);
        $views = $this->views($request);
        DB::transaction(function () use ($project, $views, $request): void {
            ProjectView::query()->where('project_id', $project->id)->lockForUpdate()->get();
            ProjectView::query()->where('project_id', $project->id)->delete();
            foreach ($views as $position => $view) {
                ProjectView::query()->create(['project_id' => $project->id, 'view_key' => $view['id'], 'name' => $view['name'], 'groups' => $view['groups'], 'position' => $position + 1, 'user_id' => $request->user()->getAuthIdentifier()]);
            }
        });

        return response()->json(['views' => $this->list($project)]);
    }

    /** Adds views kept from a browser whose names are new to the project, up to the limit. */
    public function keep(Request $request): JsonResponse
    {
        $project = $this->project($request);
        $views = $this->views($request);
        DB::transaction(function () use ($project, $views, $request): void {
            $existing = ProjectView::query()->where('project_id', $project->id)->lockForUpdate()->get();
            $names = $existing->pluck('name')->all();
            $keys = $existing->pluck('view_key')->all();
            $position = (int) $existing->max('position');
            foreach ($views as $view) {
                if (count($names) >= ProjectViews::MAX_SAVED || in_array($view['name'], $names, true)) {
                    continue;
                }
                $key = in_array($view['id'], $keys, true) ? substr(bin2hex(random_bytes(6)), 0, 12) : $view['id'];
                ProjectView::query()->create(['project_id' => $project->id, 'view_key' => $key, 'name' => $view['name'], 'groups' => $view['groups'], 'position' => ++$position, 'user_id' => $request->user()->getAuthIdentifier()]);
                $names[] = $view['name'];
                $keys[] = $key;
            }
        });

        return response()->json(['views' => $this->list($project)]);
    }

    private function project(Request $request): Project
    {
        abort_unless(app(WorkspaceAccess::class)->allows($request->user(), app(WorkspaceContext::class)->current(), 'edit'), 403);

        return Project::query()->whereKey($request->route('project'))->firstOrFail();
    }

    /**
     * Valid views with clean names and known groups in page order; later duplicates of a name are dropped.
     *
     * @return list<array{id: string, name: string, groups: list<string>}>
     */
    private function views(Request $request): array
    {
        $values = $request->validate([
            'views' => ['present', 'array', 'max:'.ProjectViews::MAX_SAVED],
            'views.*.id' => ['required', 'string', 'regex:/^[a-z0-9]{8,16}$/'],
            'views.*.name' => ['required', 'string', 'max:80'],
            'views.*.groups' => ['required', 'array', 'min:1'],
            'views.*.groups.*' => ['string', Rule::in(array_keys(ProjectLayout::GROUPS))],
        ]);
        $clean = [];
        foreach ($values['views'] as $view) {
            $name = mb_substr(trim((string) preg_replace('/[\x00-\x1F\x7F]/u', '', $view['name'])), 0, 40);
            if ($name === '' || isset($clean[$name])) {
                continue;
            }
            $clean[$name] = ['id' => $view['id'], 'name' => $name, 'groups' => ProjectViews::parse($view['groups'])];
        }

        return array_values($clean);
    }

    /** @return list<array{id: string, name: string, groups: list<string>}> */
    private function list(Project $project): array
    {
        return ProjectView::query()->where('project_id', $project->id)->orderBy('position')->get()
            ->map(fn (ProjectView $view): array => ['id' => $view->view_key, 'name' => $view->name, 'groups' => $view->groups])->all();
    }
}
