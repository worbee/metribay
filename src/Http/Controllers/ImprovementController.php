<?php

namespace Metribay\Core\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Metribay\Core\Contracts\WorkspaceAccess;
use Metribay\Core\Http\Middleware\DemoMode;
use Metribay\Core\Jobs\ScanImprovements;
use Metribay\Core\Models\ImprovementScan;
use Metribay\Core\Models\Project;
use Metribay\Core\Services\ImprovementSuggestions;
use Metribay\Core\Services\WorkspaceContext;

final class ImprovementController
{
    public function show(Request $request, ImprovementSuggestions $suggestions): View
    {
        $project = $this->project($request);
        $workspace = app(WorkspaceContext::class)->current();
        $scan = $suggestions->current($project);

        return view('metribay::improvements', ['workspace' => $workspace, 'project' => $project,
            'reports' => $suggestions->search($project), 'scan' => $scan,
            'eligible' => $suggestions->inputs($project) !== null,
            'mayEdit' => ! $project->archived && ! DemoMode::enabled() && app(WorkspaceAccess::class)->allows($request->user(), $workspace, 'edit')]);
    }

    public function scan(Request $request, ImprovementSuggestions $suggestions): RedirectResponse
    {
        $project = $this->editor($request);
        $scan = $suggestions->queue($project);
        if (! $scan) {
            return $this->back($project)->with('status', __('Connect Search Console and import your sitemap first. You can scan once a day.'));
        }
        try {
            ScanImprovements::dispatch((int) $scan->workspace_id, (int) $project->id, $scan->generation);
        } catch (\Throwable $exception) {
            ImprovementScan::query()->whereKey($scan->id)->where('generation', $scan->generation)->update(['status' => 'failed']);
            report($exception);

            return $this->back($project)->with('status', __('Scan could not finish. Previous results, if any, are kept.'));
        }

        return $this->back($project)->with('status', __('Scan queued. Refresh this page in a few minutes.'));
    }

    public function dismiss(Request $request, ImprovementSuggestions $suggestions): RedirectResponse
    {
        $project = $this->editor($request);
        $key = $request->validate(['key' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/D']])['key'];
        DB::transaction(function () use ($project, $suggestions, $key): void {
            $scan = $suggestions->current($project);
            abort_unless($scan !== null, 404);
            $scan = ImprovementScan::query()->lockForUpdate()->findOrFail($scan->id);
            $results = $scan->results;
            $found = false;
            foreach ($results as &$result) {
                if ($result['key'] === $key && $result['status'] === 'open') {
                    $result['status'] = 'dismissed';
                    $found = true;
                }
            }
            unset($result);
            abort_unless($found, 404);
            $scan->update(['results' => $results]);
        });

        return $this->back($project);
    }

    private function project(Request $request): Project
    {
        return Project::query()->findOrFail($request->route('project'));
    }

    private function editor(Request $request): Project
    {
        abort_unless(! DemoMode::enabled() && app(WorkspaceAccess::class)->allows($request->user(), app(WorkspaceContext::class)->current(), 'edit'), 403);
        $project = $this->project($request);
        abort_if($project->archived, 403);

        return $project;
    }

    private function back(Project $project): RedirectResponse
    {
        return redirect()->route('metribay.projects.improvements', ['workspace' => app(WorkspaceContext::class)->current()->slug, 'project' => $project->id]);
    }
}
