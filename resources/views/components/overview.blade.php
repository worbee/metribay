<div class="overview" data-hourly-refresh @if(collect($projects)->flatMap(fn ($item) => $item['sources'] ?? [])->contains('status', 'pending')) data-import-pending @endif>
    @php
        $visibleProjects = collect($projects);
        $sourceList = $visibleProjects->flatMap(fn($item) => $item['sources'] ?? []);
        $managedList = $visibleProjects->flatMap(fn($item) => $item['managed'] ?? []);
        // Period, layout and Customise only matter once some project has a data source.
        $hasSources = $sourceList->isNotEmpty() || $managedList->isNotEmpty();
        $attentionCount = $sourceList->concat($managedList)->filter(fn($source) => in_array($source['status'], ['failed','delayed']))->count();
        $activeSources = $sourceList->filter(fn($source) => $source['enabled'] ?? false)->count() + $managedList->where('status', '!=', 'disabled')->count();
        $statusLabels = ['healthy'=>__('Up to date'),'delayed'=>__('Delayed'),'failed'=>__('Needs attention'),'pending'=>__('Awaiting first sync'),'disabled'=>__('Paused'),'empty'=>__('No data sources yet.')];
        // The group stays when the period changes.
        $listQuery = array_filter(['group' => $selectedGroup ?? '']);
    @endphp
    <header class="page-heading overview-heading">
        <div class="overview-title"><h1>{{ __('Projects') }}</h1>@if(count($projects))<span class="overview-project-count">{{ $visibleProjects->count() }}</span>@endif</div>
        <div class="heading-actions">@if($hasSources)@include('metribay::partials/period-switch', ['periodUrl' => fn (array $query): string => route('metribay.dashboard', ['workspace' => $workspace->slug] + $query + $listQuery), 'rangeAction' => route('metribay.dashboard', $workspace->slug), 'rangeHidden' => $listQuery])@endif @if($canEdit ?? false)<a class="button button-primary" href="{{ route('metribay.projects.create', $workspace->slug) }}">@include('metribay::partials/icon', ['name'=>'plus']) {{ __('Add project') }}</a>@endif</div>
    </header>
    @if(($canEdit ?? false) && $sourceList->contains(fn($source) => $source['enabled'] ?? false) && !collect($projects)->flatMap(fn($project) => $project['sources'])->contains(fn($source) => $source['last_success_at']))
    <section class="setup-checklist" aria-label="{{ __('Dashboard setup') }}"><h2>{{ __('Your first dashboard') }}</h2><ol><li>✓ {{ __('Project created and data source added') }}</li><li>{{ $attentionCount ? __('First import needs attention — review the data source below') : __('First import queued or running') }}</li><li>{{ __('View your metrics when the import finishes') }}</li></ol><p class="field-hint">{{ __('You can leave this page. Importing continues in the background.') }}</p></section>
    @endif
    @if(count($projects))
    <div class="overview-toolbar">
        <div class="filter-search">@include('metribay::partials/icon', ['name'=>'eye'])<label class="sr-only" for="project-search">{{ __('Find a project') }}</label><input id="project-search" type="search" placeholder="{{ __('Find a project…') }}" data-project-search autocomplete="off"></div>
        <div class="overview-freshness">@if($attentionCount)<span class="attention-dot" aria-hidden="true"></span>{{ trans_choice('{1} :count data source needs attention|[2,*] :count data sources need attention', $attentionCount, ['count' => $attentionCount]) }}@else<span @class(['status-dot','dot-neutral'=>!$activeSources]) aria-hidden="true"></span>{{ $activeSources ? __('Data source health looks clear') : ($sourceList->isNotEmpty() ? __('Automatic collection is paused') : __('Ready for your first data source')) }}@endif<span class="refresh-state" wire:loading>@include('metribay::partials/icon', ['name'=>'refresh']) {{ __('Updating') }}</span></div>
        @if($hasSources)
        <div class="overview-view-actions">
            <div class="view-switch layout-switch" role="group" aria-label="{{ __('Show projects as') }}">
                <button type="button" wire:click="setLayout('cards')" aria-pressed="{{ $layout === 'cards' ? 'true' : 'false' }}">@include('metribay::partials/icon', ['name'=>'cards']){{ __('Cards') }}</button>
                <button type="button" wire:click="setLayout('table')" aria-pressed="{{ $layout === 'table' ? 'true' : 'false' }}">@include('metribay::partials/icon', ['name'=>'rows']){{ __('Table') }}</button>
            </div>
            @if($mayCustomise && !$customising)<button type="button" class="button button-secondary button-small" wire:click="customise(true)">@include('metribay::partials/icon', ['name'=>'settings']){{ __('Customise') }}</button>@endif
        </div>
        @endif
    </div>
    @if($customising)
    <div class="edit-bar" role="region" aria-label="{{ __('Customise the project index') }}">
        <p><strong>{{ __('Customising') }}</strong> {{ __('Saved for everyone in this workspace. Only editors can change it.') }}</p>
        <div class="edit-bar-actions">
            <button type="button" class="button button-quiet button-small" wire:click="resetLayout" wire:confirm="{{ __('Go back to the suggested order, card metrics and columns for everyone in this workspace?') }}">{{ __('Reset to suggested') }}</button>
            <button type="button" class="button button-primary button-small" wire:click="customise(false)">{{ __('Done') }}</button>
        </div>
    </div>
    @endif
    @endif
    <div @class(['project-index', 'is-customising' => $customising]) wire:loading.class="is-updating">
    @if(count($projects))
        @include($layout === 'cards' ? 'metribay::partials/overview-cards' : 'metribay::partials/overview-table')
    @else
        <div class="empty-state">@include('metribay::partials/icon',['name'=>'chart'])<span class="eyebrow">{{ __('A clear place to start') }}</span><h2>{{ __('Create your first project') }}</h2><p>{{ __('A project brings a website, app or product’s analytics, search, development and uptime data into one view.') }}</p>@if($canEdit ?? false)<a class="button button-primary" href="{{ route('metribay.projects.create', $workspace->slug) }}">@include('metribay::partials/icon',['name'=>'plus']) {{ __('Create your first project') }}</a>@endif</div>
    @endif
    </div>
    <div class="search-empty empty-state" data-search-empty hidden><h2>{{ __('No matching projects') }}</h2><p>{{ __('Try another project name or domain.') }}</p></div>
    @if(count($projects))
    <ul class="unusual-legend" aria-label="{{ __('Chart key') }}">
        <li><span class="legend-line" aria-hidden="true"></span>{{ __('Usual days') }}</li>
        <li><span class="legend-dot" aria-hidden="true"></span>{{ __('High: at least twice the usual day') }}</li>
        <li><span class="legend-dot is-low" aria-hidden="true"></span>{{ __('Low: half the usual day or less, or a monitor down') }}</li>
        <li><span class="legend-gap" aria-hidden="true"></span>{{ __('No data, not zero') }}</li>
    </ul>
    <div class="data-note">@include('metribay::partials/icon',['name'=>'info'])<p>{{ $layout === 'cards' ? __('The usual day is the median of the 14 days before.') : __('Dots mark unusual days: at least twice the usual day, or half of it or less, compared with the 14 days before. Counts are summed; the same visits measured by two tools never are. A dot in a cell means no source, a dash means unavailable. Gaps show missing data.') }}</p></div>
    @endif
</div>
