<?php

namespace Metribay\Core\Livewire;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Metribay\Core\Contracts\ManagedSources;
use Metribay\Core\Contracts\WorkspaceAccess;
use Metribay\Core\Http\Middleware\DemoMode;
use Metribay\Core\Metrics\Period;
use Metribay\Core\Metrics\ProjectFindings;
use Metribay\Core\Metrics\ProjectLayout;
use Metribay\Core\Metrics\ProjectViews;
use Metribay\Core\Models\HiddenChart;
use Metribay\Core\Models\Project;
use Metribay\Core\Models\ProjectEvent;
use Metribay\Core\Models\ProjectLayoutItem;
use Metribay\Core\Models\ProjectView;
use Metribay\Core\Models\Workspace;
use Metribay\Core\Services\AudienceBreakdowns;
use Metribay\Core\Services\CompetitorPages;
use Metribay\Core\Services\DashboardData;
use Metribay\Core\Services\ManagedSource;
use Metribay\Core\Services\ManagedSourceOffer;
use Metribay\Core\Services\ProviderCatalog;
use Metribay\Core\Services\SearchBreakdowns;
use Metribay\Core\Services\SearchQueries;
use Metribay\Core\Services\WorkspaceContext;

class ProjectCharts extends Component
{
    #[Locked]
    public int $workspaceId;

    #[Locked]
    public int $projectId;

    #[Locked]
    public int $days = 30;

    #[Locked]
    public string $from = '';

    #[Locked]
    public string $to = '';

    /** "overview", a preset, or empty. Empty opens All metrics unless groups selects a custom mix. */
    #[Url(as: 'view', except: '')]
    public string $view = '';

    /** Comma-separated chart groups for a custom view. Empty on Overview, All metrics and presets. */
    #[Url(as: 'groups', except: '')]
    public string $groups = '';

    /** Archived month (Y-m) shown by Top queries instead of the period; empty for the period. */
    #[Url(as: 'queries', except: '')]
    public string $queryMonth = '';

    /** Month (Y-m) the archived month is compared with, "none", or empty for the month before. */
    #[Url(as: 'compare', except: '')]
    public string $queryCompare = '';

    #[Locked]
    public bool $monthChecked = false;

    /** Customise mode on All metrics: arrows, sizes and Hide for editors. Changes are shared with the workspace. */
    public bool $customising = false;

    /**
     * Group keys as All metrics shows them, so an arrow moves a group past the one beside it.
     *
     * @var list<string>
     */
    #[Locked]
    public array $groupOrder = [];

    /**
     * Chart keys per group as shown.
     *
     * @var array<string, list<string>>
     */
    #[Locked]
    public array $chartOrder = [];

    public function customise(bool $on = true): void
    {
        $this->customising = $on && $this->mayCustomise();
    }

    public function moveGroup(string $key, int $by): void
    {
        $this->asEditor(function (Project $project) use ($key, $by): void {
            $order = $this->swapped($this->groupOrder, $key, $by);
            foreach ($order ?? [] as $position => $group) {
                $this->store($project, 'group', $group, ['position' => $position + 1]);
            }
        });
    }

    /** Moves a chart earlier (-1) or later (+1) within its group. */
    public function moveChart(string $group, string $key, int $by): void
    {
        $this->asEditor(function (Project $project) use ($group, $key, $by): void {
            $order = $this->swapped($this->chartOrder[$group] ?? [], $key, $by);
            foreach ($order ?? [] as $position => $chart) {
                $this->store($project, 'chart', $chart, ['position' => $position + 1]);
            }
        });
    }

    /** "l" (large chart), "s" (small chart) or "n" (number). */
    public function sizeChart(string $key, string $size): void
    {
        if (! in_array($size, ['l', 's', 'n'], true) || ! $this->isChart($key)) {
            return;
        }
        $this->asEditor(fn (Project $project) => $this->store($project, 'chart', $key, ['size' => $size]));
    }

    public function hideChart(string $key): void
    {
        if ($this->isChart($key)) {
            $this->asEditor(fn (Project $project) => $this->store($project, 'chart', $key, ['hidden' => true]));
        }
    }

    /** Shows a hidden chart again, with every source it had: the whole chart and any source hidden from it. */
    public function showChart(string $key): void
    {
        if (! $this->isChart($key)) {
            return;
        }
        $this->asEditor(function (Project $project) use ($key): void {
            $this->store($project, 'chart', $key, ['hidden' => false]);
            HiddenChart::query()->where('project_id', $project->id)->where('metric_key', $key)->delete();
        });
    }

    /** Hides the host's group as a whole; Core's own groups are hidden chart by chart. */
    public function hideGroup(string $key): void
    {
        if ($key === ProjectLayout::HOST_GROUP) {
            $this->asEditor(fn (Project $project) => $this->store($project, 'group', $key, ['hidden' => true]));
        }
    }

    public function showGroup(string $key): void
    {
        if ($key === ProjectLayout::HOST_GROUP) {
            $this->asEditor(fn (Project $project) => $this->store($project, 'group', $key, ['hidden' => false]));
        }
    }

    /** Back to the suggested layout for everyone. Saved views and hidden Top queries or breakdowns stay. */
    public function resetLayout(): void
    {
        $this->asEditor(fn (Project $project) => ProjectLayoutItem::query()->where('project_id', $project->id)->delete());
    }

    public function render(): View
    {
        abort_unless(auth()->check(), 401);
        $workspace = Workspace::query()->findOrFail($this->workspaceId);
        abort_unless(app(WorkspaceAccess::class)->allows(auth()->user(), $workspace, 'view'), 404);
        $period = Period::fromInput($this->days, $this->from, $this->to);
        abort_if($period === null, 422);
        request()->attributes->set('metribay.workspace', $workspace);
        $rawGroups = request()->query('groups');
        $resolved = ProjectViews::resolve($this->view, is_array($rawGroups) ? $rawGroups : (is_string($rawGroups) ? $rawGroups : $this->groups));
        if ($resolved['kind'] === 'custom') {
            $this->groups = implode(',', $resolved['groups']);
        }

        return app(WorkspaceContext::class)->run($workspace, function () use ($workspace, $period, $resolved) {
            $project = Project::query()->findOrFail($this->projectId);
            $projectView = $resolved['kind'];
            $metricsView = $projectView !== 'overview';
            $data = app(DashboardData::class);
            $projectData = $data->projects($period, $project->id)[0] ?? ['sources' => [], 'summary' => []];
            $sources = $projectData['sources'];
            $events = ProjectEvent::query()->where('project_id', $project->id)->orderByDesc('date')->orderByDesc('id')->get();
            $hidden = HiddenChart::query()->where('project_id', $project->id)->get();
            foreach ($sources as &$source) {
                $range = $source['metrics'][0] ?? null;
                // Chart markers are part of All metrics. Overview keeps the event count in the header only.
                $source['events'] = $metricsView && $range ? $this->chartEvents($events, (int) $source['id'], CarbonImmutable::parse($range['start_date']), CarbonImmutable::parse($range['end_date'])) : [];
                // Hidden charts leave the page only; context such as page speed test details still reads every metric.
                $hiddenKeys = $hidden->where('source_id', (int) $source['id'])->pluck('metric_key')->all();
                $source['all_metrics'] = $source['metrics'];
                $source['metrics'] = array_values(array_filter($source['metrics'], fn (array $metric): bool => ! in_array($metric['key'], $hiddenKeys, true)));
                $source['hidden_keys'] = $hiddenKeys;
                $source['hidden_count'] = count($hiddenKeys);
                $monitor = null;
                foreach ($source['metrics'] as $metric) {
                    if ($metric['key'] === 'monitor_status') {
                        $monitor = $metric;
                        break;
                    }
                }
                $source['attention_anchor'] = empty($source['error_code']) && in_array($monitor['value'] ?? null, [8, 9, 8.0, 9.0], true)
                    ? 'chart-'.$source['id'].'-monitor_status'
                    : 'source-attention-'.$source['id'];
            }
            unset($source);
            $searchQueries = app(SearchQueries::class);
            $queryIds = array_map(fn (array $source): int => (int) $source['id'], array_filter($sources, fn (array $source): bool => ! in_array(SearchQueries::CHART_KEY, $source['hidden_keys'], true)));
            $months = $searchQueries->months(array_values($queryIds));
            // Unknown or removed months fall back to the period instead of an error.
            // A custom range that is exactly an archived month opens on that month, once; the menu can still leave it.
            if ($metricsView && ! $this->monthChecked && $this->queryMonth === '' && in_array($period->calendarMonth(), $months, true)) {
                $this->queryMonth = (string) $period->calendarMonth();
            }
            if ($metricsView) {
                $this->monthChecked = true;
            }
            $month = in_array($this->queryMonth, $months, true) ? $this->queryMonth : null;
            $compare = $month !== null && ($this->queryCompare === 'none' || (in_array($this->queryCompare, $months, true) && $this->queryCompare !== $month)) ? $this->queryCompare : null;
            $queries = $metricsView ? $searchQueries->forSources($sources, $period, $month, $compare) : [];
            $breakdowns = $metricsView ? app(AudienceBreakdowns::class)->forSources($sources, $period) + app(SearchBreakdowns::class)->forSources($sources, $period) : [];
            foreach ($sources as &$source) {
                $source['queries'] = in_array((int) $source['id'], $queryIds, true) ? ($queries[(int) $source['id']] ?? null) : null;
                // Breakdown blocks a viewer hid for this source stay off the page, like hidden charts.
                $source['breakdowns'] = [];
                foreach (ProjectLayout::blocks() as $block => $dimensions) {
                    if (! in_array($block, $source['hidden_keys'], true)) {
                        $source['breakdowns'][$block] = array_intersect_key($breakdowns[(int) $source['id']] ?? [], array_flip($dimensions));
                    }
                }
            }
            unset($source);
            $singleDay = $period->days === 1;
            $this->customising = $this->customising && $projectView === 'metrics' && $this->mayCustomise();
            $layout = ProjectLayoutItem::query()->where('project_id', $project->id)->get()->groupBy('kind')
                ->map(fn ($items) => $items->keyBy('key')->map(fn (ProjectLayoutItem $item): array => ['position' => $item->position, 'size' => $item->size, 'hidden' => $item->hidden])->all())->all();
            $managed = app(ManagedSources::class)->forProject($workspace, $project);
            // The host's own group appears once the project has an active managed source that reports there.
            $searchView = config('metribay.project_search.view');
            $searchView = is_string($searchView) && array_filter($managed, fn (ManagedSource $item): bool => $item->fillsHostGroup()) !== [] ? $searchView : null;
            $hostHidden = $searchView !== null && ($layout['group'][ProjectLayout::HOST_GROUP]['hidden'] ?? false);
            $allRows = ProjectLayout::rows($sources, $singleDay, null, $layout, $this->customising, $searchView !== null);
            $this->groupOrder = [];
            $this->chartOrder = [];
            foreach ($allRows as $row) {
                foreach ($row as $group) {
                    $this->groupOrder[] = $group['key'];
                    $this->chartOrder[$group['key']] = array_values(array_unique(array_map(fn (array $card): string => $card['metric']['key'], $group['cards'])));
                }
            }
            $present = [];
            foreach ($allRows as $row) {
                foreach ($row as $group) {
                    $present[] = ['key' => $group['key'], 'title' => $group['title']];
                }
            }
            $presentKeys = array_column($present, 'key');
            $rows = $projectView === 'overview' ? [] : ($projectView === 'metrics' ? $allRows : ProjectLayout::rows($sources, $singleDay, $resolved['groups'], $layout, hostGroup: $searchView !== null));
            $visibleGroups = $projectView === 'metrics' ? null : [];
            $shownSources = [];
            if (is_array($visibleGroups)) {
                foreach ($rows as $row) {
                    foreach ($row as $group) {
                        $visibleGroups[] = $group['key'];
                        foreach ($group['sources'] as $source) {
                            $shownSources[(int) $source['id']] = true;
                        }
                    }
                }
            }
            $membership = [];
            foreach (ProjectLayout::GROUPS as $key => $metricKeys) {
                foreach ($sources as $source) {
                    if (array_intersect($source['metric_keys'] ?? ProviderCatalog::metricKeys($source['kind']), $metricKeys) !== []) {
                        $membership[(int) $source['id']][] = $key;
                    }
                }
            }
            foreach ($sources as &$source) {
                $source['attention_group'] = null;
                foreach ($membership[(int) $source['id']] ?? [] as $key) {
                    $source['attention_group'] ??= $key;
                    if ($visibleGroups === null || in_array($key, $visibleGroups, true)) {
                        $source['attention_group'] = $key;
                        break;
                    }
                }
            }
            unset($source);
            $offViewSources = [];
            if ($projectView !== 'overview' && $projectView !== 'metrics') {
                foreach ($sources as $source) {
                    if (! isset($shownSources[(int) $source['id']]) && in_array($source['status'], ['failed', 'delayed'], true)) {
                        $offViewSources[] = $source;
                    }
                }
            }
            $presets = [];
            foreach (ProjectViews::PRESETS as $key => $preset) {
                if (array_intersect($preset['groups'], $presentKeys) !== [] || $resolved['preset'] === $key) {
                    $presets[] = ['key' => $key, 'label' => $preset['label']];
                }
            }
            $linked = [];
            foreach (array_keys($projectData['summary']) as $column) {
                $group = ProjectLayout::SUMMARY[$column] ?? null;
                if ($group !== null) {
                    $linked[$group] = true;
                }
            }
            $unlinkedGroups = [];
            foreach ($rows as $row) {
                foreach ($row as $group) {
                    if (! isset($linked[$group['key']])) {
                        $unlinkedGroups[] = ['key' => $group['key'], 'title' => $group['title']];
                    }
                }
            }
            $report = ! $metricsView && $sources !== [] ? app(ProjectFindings::class)->forSources($sources, $project->id) : ['findings' => [], 'checked' => false, 'notes' => []];

            [$eventsFrom, $eventsTo] = $period->window('UTC', CarbonImmutable::now('UTC'));
            $eventCount = $events->sum(fn (ProjectEvent $event): int => count($event->occurrencesBetween($eventsFrom, $eventsTo)));
            // The header counts managed sources with the project's own data sources.
            $statusSources = array_map(fn (array $source): array => array_intersect_key($source, array_flip(['status', 'label', 'attention_anchor', 'attention_group', 'last_success_timestamp'])), $sources);
            foreach ($managed as $item) {
                $statusSources[] = ['status' => $item->status, 'label' => $item->label, 'attention_anchor' => $item->anchor !== '' ? $item->anchor : 'managed-source-'.$item->key,
                    'attention_group' => $item->fillsHostGroup() ? ProjectLayout::HOST_GROUP : $item->group,
                    // A hidden group has no place on the page to link to.
                    'attention_url' => $hostHidden && $item->fillsHostGroup() ? route('metribay.projects.edit', ['workspace' => $workspace->slug, 'project' => $project->id]).'#managed-source-'.$item->key : null,
                    'last_success_timestamp' => $item->lastSuccess?->getTimestamp()];
            }
            $competitorGroup = in_array('competitors', $visibleGroups ?? $presentKeys, true) && $projectView !== 'overview';
            $mayEdit = app(WorkspaceAccess::class)->allows(auth()->user(), $workspace, 'edit') && ! $project->archived;
            $statuses = array_count_values(array_column($statusSources, 'status'));
            $lastSync = max([0, ...array_filter(array_column($statusSources, 'last_success_timestamp'))]);

            return view('metribay::components.project-charts', [
                'workspace' => $workspace, 'project' => $project, 'sources' => $sources, 'statusSources' => $statusSources, 'rows' => $rows, 'summary' => $projectData['summary'], 'statuses' => $statuses, 'lastSync' => $lastSync ? CarbonImmutable::createFromTimestampUTC($lastSync) : null, 'days' => $period->days, 'period' => $period, 'projectView' => $projectView,
                'queryMonths' => $months, 'queryMonth' => $month, 'queryCompare' => $compare, 'hiddenCount' => $hidden->count(), 'justHidden' => $hidden->firstWhere('id', (int) session('chart_hidden')), 'eventCount' => $eventCount,
                'findings' => $report['findings'], 'findingsChecked' => $report['checked'], 'findingNotes' => $report['notes'], 'unlinkedGroups' => $unlinkedGroups,
                'presets' => $presets, 'availableGroups' => $present, 'activePreset' => $resolved['preset'], 'checkedGroups' => $projectView === 'preset' || $projectView === 'custom' ? $resolved['groups'] : [],
                'viewQuery' => ProjectViews::linkQuery($resolved), 'offViewSources' => $offViewSources, 'visibleGroups' => $visibleGroups,
                'matchGroups' => $projectView === 'custom' ? implode(',', $resolved['groups']) : '',
                'projectSearchView' => $searchView,
                'competitorPages' => $competitorGroup ? app(CompetitorPages::class)->newest($sources) : [],
                // Hosts that track search positions can compare them with a competitor's.
                'competitorOffers' => $competitorGroup && $mayEdit ? array_values(array_filter(app(ManagedSources::class)->offers($workspace, $project), fn (ManagedSourceOffer $offer): bool => $offer->group === 'search' && ! $offer->added)) : [],
                'hostHidden' => $hostHidden,
                'customising' => $this->customising, 'mayCustomise' => $projectView === 'metrics' && $this->mayCustomise(),
                'savedViews' => ProjectView::query()->where('project_id', $project->id)->orderBy('position')->get()->map(fn (ProjectView $view): array => ['id' => $view->view_key, 'name' => $view->name, 'groups' => $view->groups])->all(),
            ]);
        });
    }

    private function mayCustomise(): bool
    {
        if (DemoMode::enabled() || ! auth()->check()) {
            return false;
        }

        return app(WorkspaceAccess::class)->allows(auth()->user(), Workspace::query()->findOrFail($this->workspaceId), 'edit');
    }

    /** Runs a layout change for an editor in Customise mode, inside the workspace. Last write wins. */
    private function asEditor(callable $change): void
    {
        abort_unless(auth()->check(), 401);
        $workspace = Workspace::query()->findOrFail($this->workspaceId);
        abort_unless(app(WorkspaceAccess::class)->allows(auth()->user(), $workspace, 'view'), 404);
        if (! $this->customising || ! $this->mayCustomise()) {
            return;
        }
        app(WorkspaceContext::class)->run($workspace, fn () => $change(Project::query()->findOrFail($this->projectId)));
    }

    /**
     * The list with one item swapped with its neighbour, or null when it cannot move.
     *
     * @param  list<string>  $order
     * @return list<string>|null
     */
    private function swapped(array $order, string $key, int $by): ?array
    {
        $index = array_search($key, $order, true);
        if ($index === false || ! in_array($by, [-1, 1], true) || ! isset($order[$index + $by])) {
            return null;
        }
        [$order[$index], $order[$index + $by]] = [$order[$index + $by], $order[$index]];

        return $order;
    }

    private function isChart(string $key): bool
    {
        return in_array($key, array_merge(...array_values(ProjectLayout::GROUPS)), true);
    }

    /** @param array<string, mixed> $values */
    private function store(Project $project, string $kind, string $key, array $values): void
    {
        $item = ProjectLayoutItem::query()->firstOrNew(['project_id' => $project->id, 'kind' => $kind, 'key' => $key]);
        $item->fill($values);
        // A row that no longer changes anything is removed, so the suggested layout applies again.
        if ($item->position === null && $item->size === null && ! $item->hidden) {
            if ($item->exists) {
                $item->delete();
            }

            return;
        }
        $item->save();
    }

    /**
     * Event markers for one data source's charts: whole-project events plus its own.
     *
     * @param  iterable<ProjectEvent>  $events
     * @return list<array{date: string, title: string, color: string, automatic: bool, anchor: string}>
     */
    private function chartEvents(iterable $events, int $sourceId, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $markers = [];
        foreach ($events as $event) {
            if ($event->source_id !== null && (int) $event->source_id !== $sourceId) {
                continue;
            }
            foreach ($event->occurrencesBetween($from, $to) as $date) {
                // Where the marker opens on the events page.
                $markers[] = ['date' => $date, 'title' => $event->title, 'color' => $event->displayColor(), 'automatic' => ! $event->isCustom(), 'anchor' => $event->isCustom() && $event->recurrence ? 'occurrence-'.$event->id.'-'.$date : 'event-'.$event->id];
            }
        }
        usort($markers, fn (array $a, array $b): int => $a['date'] <=> $b['date']);

        return $markers;
    }
}
