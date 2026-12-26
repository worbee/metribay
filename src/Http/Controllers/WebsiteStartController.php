<?php

declare(strict_types=1);

namespace Metribay\Core\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Metribay\Core\Contracts\WorkspaceAccess;
use Metribay\Core\Models\Project;
use Metribay\Core\Models\Source;
use Metribay\Core\Services\WebsiteStart;
use Metribay\Core\Services\WorkspaceContext;

/** A project from a website address, then one optional competitor. No account is needed for either. */
final class WebsiteStartController
{
    public function store(Request $request, WebsiteStart $start): RedirectResponse
    {
        $this->authorize($request);
        $project = $start->start($request->validate(['website' => ['required', 'string', 'max:500']])['website']);

        return redirect()->route('metribay.projects.competitor', $this->parameters($project) + ['started' => 1]);
    }

    public function competitor(Request $request): View|RedirectResponse
    {
        $this->authorize($request);
        $project = $this->project($request);
        $sources = $project->sources()->orderBy('id')->get();

        return view('metribay::project-competitor', ['project' => $project, 'started' => $request->boolean('started'),
            'pageSpeed' => $sources->contains('kind', 'pagespeed'),
            'sitemap' => $sources->first(fn (Source $source): bool => $source->kind === 'sitemap' && ! $source->followsCompetitor()),
            'competitors' => $sources->filter(fn (Source $source): bool => $source->followsCompetitor())->pluck('label')->all()]);
    }

    public function follow(Request $request, WebsiteStart $start): RedirectResponse
    {
        $this->authorize($request);
        $project = $this->project($request);
        $source = $start->follow($project, $request->validate(['website' => ['required', 'string', 'max:500']])['website']);

        return redirect()->route('metribay.projects.show', $this->parameters($project))
            ->with('status', __('Now following :domain. The first import sets the starting point; pages they add after that are counted.', ['domain' => $source->label]));
    }

    private function authorize(Request $request): void
    {
        abort_unless(app(WorkspaceAccess::class)->allows($request->user(), app(WorkspaceContext::class)->current(), 'edit'), 403);
    }

    private function project(Request $request): Project
    {
        return Project::query()->where('archived', false)->findOrFail($request->route('project'));
    }

    /** @return array<string, mixed> */
    private function parameters(Project $project): array
    {
        return ['workspace' => app(WorkspaceContext::class)->current()->slug, 'project' => $project->id];
    }
}
