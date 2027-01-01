<?php

namespace Metribay\Core\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Metribay\Core\Contracts\ManagedSources;
use Metribay\Core\Contracts\WorkspaceAccess;
use Metribay\Core\Http\Middleware\DemoMode;
use Metribay\Core\Metrics\MetricRegistry;
use Metribay\Core\Metrics\Period;
use Metribay\Core\Metrics\ProjectFindings;
use Metribay\Core\Metrics\UnusualDays;
use Metribay\Core\Models\DismissedSuggestion;
use Metribay\Core\Models\Project;
use Metribay\Core\Models\ProjectGroup;
use Metribay\Core\Models\Workspace;
use Metribay\Core\Services\AudienceBreakdowns;
use Metribay\Core\Services\DashboardData;
use Metribay\Core\Services\ManagedSource;
use Metribay\Core\Services\ProjectIndex;
use Metribay\Core\Services\ProjectSuggestions;
use Metribay\Core\Services\UserPreferences;
use Metribay\Core\Services\WorkspaceContext;

class Dashboard extends Component
{
    #[Locked]
    public int $workspaceId;

    #[Url]
    public int $days = 30;

    /** First and last date of a custom range; both empty for the last N days or yesterday. */
    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    #[Url(as: 'group')]
    public string $selectedGroup = '';

    /** Customise mode: arrows to order projects, card metrics and table columns. Editors only. */
    public bool $customising = false;

    /** Cards or table, the viewer's own choice; saved on the account. */
    public function setLayout(string $layout): void
    {
        if (in_array($layout, ['cards', 'table'], true)) {
            UserPreferences::set(auth()->user(), 'layout', $layout);
        }
    }

    public function customise(bool $on = true): void
    {
        $this->customising = $on && $this->mayCustomise();
    }

    public function moveProject(int $projectId, int $by): void
    {
        $this->asEditor(function () use ($projectId, $by): void {
            ProjectIndex::move(array_column($this->orderedProjects(), 'id'), $projectId, $by);
        });
    }

    /** "left", "right", "remove" or "add" for one metric box on a project's card. */
    public function editCard(int $projectId, string $action, string $column): void
    {
        $this->asEditor(function () use ($projectId, $action, $column): void {
            $project = Project::query()->with('sources')->where('archived', false)->find($projectId);
            $summary = $project ? array_fill_keys(ProjectIndex::reported($project), true) : [];
            if (! $project || ($action === 'add' && ! isset($summary[$column]))) {
                return;
            }
            $display = is_array($project->display) ? $project->display : [];
            $edited = ProjectIndex::edit(ProjectIndex::cardMetrics($display, $summary), $action, $column);
            if ($edited !== null) {
                $display['cards'] = $edited;
                $project->forceFill(['display' => $display])->save();
            }
        });
    }

    /** "left", "right", "remove" or "add" for one table column; shared with the workspace. */
    public function editColumn(string $action, string $column): void
    {
        $this->asEditor(function (Workspace $workspace) use ($action, $column): void {
            $reported = Project::query()->with('sources')->where('archived', false)->get()->flatMap(fn (Project $project): array => ProjectIndex::reported($project))->unique()->all();
            $present = array_values(array_intersect(array_keys(DashboardData::CATEGORIES), $reported));
            if ($action === 'add' && ! in_array($column, $present, true)) {
                return;
            }
            $edited = ProjectIndex::edit(ProjectIndex::columns($workspace, $present), $action, $column, ProjectIndex::MAX_COLUMNS);
            if ($edited !== null) {
                $workspace->forceFill(['overview_columns' => $edited])->save();
            }
        });
    }

    /** Back to the suggested order, card metrics and columns for everyone in the workspace. */
    public function resetLayout(): void
    {
        $this->asEditor(function (Workspace $workspace): void {
            Project::query()->update(['position' => null]);
            Project::query()->whereNotNull('display')->get()->each(function (Project $project): void {
                $display = $project->display;
                unset($display['cards']);
                $project->forceFill(['display' => $display ?: null])->save();
            });
            $workspace->forceFill(['overview_columns' => null])->save();
        });
    }

    /** "Not now" on a project's suggestion: the next one shows instead. */
    public function dismissSuggestion(int $projectId, string $key): void
    {
        if (! isset(ProjectSuggestions::ALL[$key])) {
            return;
        }
        $this->asEditor(function () use ($projectId, $key): void {
            if (Project::query()->whereKey($projectId)->exists()) {
                DismissedSuggestion::query()->firstOrCreate(['project_id' => $projectId, 'suggestion' => $key], ['user_id' => auth()->id()]);
            }
        }, false);
    }

    public function render(): View
    {
        $workspace = $this->workspace();
        $period = Period::fromInput($this->days, $this->from, $this->to);
        abort_if($period === null, 422);
        request()->attributes->set('metribay.workspace', $workspace);
        $this->customising = $this->customising && $this->mayCustomise();

        return app(WorkspaceContext::class)->run($workspace, function () use ($workspace, $period) {
            $projects = $this->orderedProjects($period);
            $layout = ProjectIndex::layout(auth()->user(), count($projects));
            $present = $this->presentColumns($projects);
            $labels = ProjectIndex::labels();
            $stripLabels = ['uptime' => __('Uptime'), 'development' => __('Commits')] + $labels;
            $models = Project::query()->whereIn('id', array_column($projects, 'id'))->get(['id', 'display'])->keyBy('id');
            foreach ($projects as &$project) {
                $project['strip'] = DashboardData::strip($project['summary'], $stripLabels, $period->days);
                $project['cards'] = ProjectIndex::cardMetrics($models->get($project['id'])?->display, $project['summary']);
            }
            unset($project);
            if ($layout === 'cards') {
                $projects = $this->withCardDetails($projects, $period);
            }

            return view('metribay::components.overview', ['workspace' => $workspace, 'projects' => $projects, 'groups' => ProjectGroup::query()->orderBy('name')->pluck('name')->all(), 'days' => $period->days, 'period' => $period, 'selectedGroup' => $this->selectedGroup,
                'layout' => $layout, 'columns' => ProjectIndex::columns($workspace, $present), 'presentColumns' => $present, 'columnLabels' => $labels,
                'totals' => $layout === 'table' && count($projects) > 1 ? $this->totals($projects, $present, $stripLabels, $period) : null,
                'suggestions' => $layout === 'cards' && ($this->canEdit($workspace)) ? ProjectSuggestions::next($projects) : [],
                'customising' => $this->customising, 'mayCustomise' => $this->mayCustomise()]);
        });
    }

    private function workspace(): Workspace
    {
        abort_unless(auth()->check(), 401);
        $workspace = Workspace::query()->findOrFail($this->workspaceId);
        abort_unless(app(WorkspaceAccess::class)->allows(auth()->user(), $workspace, 'view'), 404);

        return $workspace;
    }

    private function canEdit(Workspace $workspace): bool
    {
        return app(WorkspaceAccess::class)->allows(auth()->user(), $workspace, 'edit');
    }

    /** The public demo shows the index as it is; nothing there can be stored. */
    private function mayCustomise(): bool
    {
        return ! DemoMode::enabled() && auth()->check() && $this->canEdit($this->workspace());
    }

    /**
     * Runs a change for editors inside the workspace. Layout changes need Customise mode to be open.
     *
     * @param  callable(Workspace): void  $change
     */
    private function asEditor(callable $change, bool $customise = true): void
    {
        $workspace = $this->workspace();
        if (DemoMode::enabled() || ! $this->canEdit($workspace) || ($customise && ! $this->customising)) {
            return;
        }
        app(WorkspaceContext::class)->run($workspace, fn () => $change($workspace));
    }

    /**
     * Active projects with their managed sources, in the order editors gave them.
     *
     * @return list<array<string, mixed>>
     */
    private function orderedProjects(?Period $period = null): array
    {
        $workspace = $this->workspace();

        return app(WorkspaceContext::class)->run($workspace, function () use ($workspace, $period): array {
            $projects = app(DashboardData::class)->overview($period ?? Period::fromInput($this->days, $this->from, $this->to) ?? Period::preset(30));
            // Host-run sources (such as managed SEO tracking) count with each project's own data sources.
            $models = Project::query()->whereIn('id', array_column($projects, 'id'))->get()->keyBy('id');
            foreach ($projects as &$project) {
                $model = $models->get($project['id']);
                // One its owner turned off leaves the index; Project settings still list it.
                $managed = $model ? array_values(array_filter(app(ManagedSources::class)->forProject($workspace, $model), fn (ManagedSource $item): bool => $item->active)) : [];
                $project['managed'] = array_map(fn (ManagedSource $item): array => ['label' => $item->label, 'status' => $item->status], $managed);
                $project['managed_search'] = array_filter($managed, fn (ManagedSource $item): bool => $item->fillsHostGroup()) !== [];
                if ($project['managed'] !== []) {
                    $project['status'] = DashboardData::worstStatus([...array_column($project['sources'], 'status'), ...array_column($project['managed'], 'status')]);
                }
            }
            unset($project);

            return ProjectIndex::ordered($projects, $models->map(fn (Project $project): ?int => $project->position)->all());
        });
    }

    /**
     * Columns at least one project reports, in overview order.
     *
     * @param  list<array<string, mixed>>  $projects
     * @return list<string>
     */
    private function presentColumns(array $projects): array
    {
        return array_values(array_filter(array_keys(DashboardData::CATEGORIES), fn (string $column): bool => collect($projects)->contains(fn (array $project): bool => isset($project['summary'][$column]))));
    }

    /**
     * Recent findings, where visits came from and top pages, for the side of each card.
     *
     * @param  list<array<string, mixed>>  $projects
     * @return list<array<string, mixed>>
     */
    private function withCardDetails(array $projects, Period $period): array
    {
        $findings = app(ProjectFindings::class);
        $breakdowns = app(AudienceBreakdowns::class);
        foreach ($projects as &$project) {
            $report = $project['sources'] !== [] ? $findings->forSources($project['sources'], $project['id']) : ['findings' => [], 'checked' => false];
            $project['findings'] = $report['findings'];
            $project['findings_checked'] = $report['checked'];
            $reports = $project['sources'] !== [] ? $breakdowns->forSources($project['sources'], $period) : [];
            // The analytics source with the most visits speaks for the project.
            $best = collect($reports)->sortByDesc(fn (array $byDimension): float => (float) ($byDimension['channel']['total'] ?? 0))->first() ?? [];
            $project['channels'] = array_slice($best['channel']['rows'] ?? [], 0, 5);
            $project['pages'] = array_slice(collect($reports)->map(fn (array $byDimension): array => $byDimension['landing_page']['rows'] ?? [])->first(fn (array $rows): bool => $rows !== []) ?? [], 0, 5);
        }
        unset($project);

        return $projects;
    }

    /**
     * The All projects row of the table. Counts add up; a day where any project is missing stays a gap.
     * Visitors are never summed, uptime counts the monitors that are up, and page speed is not added up.
     *
     * @param  list<array<string, mixed>>  $projects
     * @param  list<string>  $present
     * @param  array<string, string>  $labels
     * @return array<string, mixed>
     */
    private function totals(array $projects, array $present, array $labels, Period $period): array
    {
        $cells = [];
        foreach ($present as $column) {
            $members = array_values(array_filter(array_map(fn (array $project): ?array => $project['summary'][$column] ?? null, $projects)));
            if ($column === 'uptime') {
                $cells[$column] = ['up' => array_sum(array_column($members, 'up')), 'total' => array_sum(array_column($members, 'total')), 'down' => array_sum(array_column($members, 'down'))];

                continue;
            }
            if ($column === 'speed') {
                continue;
            }
            $reported = array_values(array_filter($members, fn (array $cell): bool => $cell['value'] !== null));
            $value = $reported ? array_sum(array_column($reported, 'value')) : null;
            $previous = $reported && ! in_array(null, array_column($reported, 'previous'), true) ? array_sum(array_column($reported, 'previous')) : null;
            // Money is added up per currency; several currencies list one amount each and have no single total.
            $amounts = [];
            foreach ($members as $member) {
                foreach ($member['amounts'] ?? [] as $amount) {
                    $amounts[$amount['currency']] = ($amounts[$amount['currency']] ?? 0.0) + $amount['value'];
                }
            }
            arsort($amounts);
            $mixed = count($amounts) > 1;
            if (($members[0]['unit'] ?? null) === 'currency' && count($amounts) !== 1) {
                $value = null;
                $previous = null;
            }
            $length = max(array_map(fn (array $cell): int => count($cell['series']), $members) ?: [0]);
            $series = [];
            for ($i = 0; $i < $length; $i++) {
                $day = array_map(fn (array $cell): ?float => $cell['series'][$i] ?? null, $members);
                $series[] = in_array(null, $day, true) ? null : (float) array_sum($day);
            }
            if ($mixed) {
                $series = [];
            }
            $snapshot = MetricRegistry::get(DashboardData::CATEGORIES[$column])->snapshot;
            $dayMarks = [];
            if (! $snapshot && ! $mixed && $period->days <= DashboardData::SPARKLINE_POINTS) {
                // A day that is not final in one project is not final for the total.
                $partialDays = array_values(array_unique(array_merge(...array_map(fn (array $cell): array => $cell['partial_days'] ?? [], $members))));
                $dayMarks = UnusualDays::mark($series, partial: $partialDays);
            }
            $cells[$column] = ['value' => $value, 'previous' => $previous, 'secondary' => $column === 'development' ? array_sum(array_column($reported, 'secondary')) : null,
                'change' => ! $snapshot && $value !== null && $previous !== null && $previous > 0 ? 100 * ($value - $previous) / $previous : null,
                'unit' => $members[0]['unit'] ?? 'count', 'amounts' => array_map(fn (string $currency, float $amount): array => ['currency' => $currency, 'value' => $amount], array_keys($amounts), $amounts), 'partial' => false, 'series' => $series, 'marks' => $dayMarks, 'day_marks' => $dayMarks, 'start_date' => $members[0]['start_date'] ?? null, 'missing' => [], 'parts' => []];
        }

        return ['cells' => $cells, 'strip' => DashboardData::strip(array_filter($cells, fn (array $cell): bool => isset($cell['day_marks'])), $labels, $period->days)];
    }
}
