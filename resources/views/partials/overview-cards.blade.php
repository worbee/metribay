{{-- One card per project: its chosen metrics as boxes, and beside them a panel with recent findings (or a line saying
     nothing was unusual), where visits came from, the top pages and what to connect next. --}}
<div class="project-cards">
<h2 class="sr-only">{{ __('Projects with their headline metrics: :period', ['period' => $period->label()]) }}</h2>
@foreach($projects as $item)
@php
    $projectUrl = route('metribay.projects.show', ['workspace'=>$workspace->slug,'project'=>$item['id'], ...$period->query()]);
    $routeParams = ['workspace' => $workspace->slug, 'project' => $item['id']];
    $attention = collect($item['sources'])->concat($item['managed'] ?? [])->whereIn('status', ['failed','delayed'])->count();
    $suggestion = $suggestions[$item['id']] ?? null;
    $addable = $customising ? array_values(array_diff(array_keys(array_intersect_key($columnLabels, $item['summary'])), $item['cards'])) : [];
    $pages = array_slice($item['pages'], 0, 3);
    $hasPanel = $item['cards'] || $item['findings'] || $item['channels'] || $pages;
@endphp
<article @class(['project-card', 'needs-attention' => $attention]) data-project-name="{{ mb_strtolower($item['name'].' '.($item['domain'] ?? '')) }}" wire:key="card-{{ $item['id'] }}" aria-labelledby="project-card-{{ $item['id'] }}">
    <header class="project-card-head">
        @if($customising)
        <div class="move-buttons">
            <button type="button" class="icon-button" wire:click="moveProject({{ $item['id'] }}, -1)" @disabled($loop->first) aria-label="{{ __('Move :name up', ['name' => $item['name']]) }}">↑</button>
            <button type="button" class="icon-button" wire:click="moveProject({{ $item['id'] }}, 1)" @disabled($loop->last) aria-label="{{ __('Move :name down', ['name' => $item['name']]) }}">↓</button>
        </div>
        @endif
        <span class="project-mark" aria-hidden="true">@if($item['domain'])<img class="project-favicon" src="{{ route('metribay.projects.favicon', ['workspace'=>$workspace->slug, 'project'=>$item['id'], 'v'=>substr(hash('sha256', $item['domain']), 0, 12)]) }}" width="20" height="20" alt="" loading="lazy" decoding="async">@else{{ mb_strtoupper(mb_substr($item['name'], 0, 1)) }}@endif</span>
        <div class="project-card-title">
            <h2 id="project-card-{{ $item['id'] }}"><a class="project-link" href="{{ $projectUrl }}">{{ $item['name'] }}</a></h2>
            <span class="project-meta">@if($attention)<span class="project-attention">{{ trans_choice('{1} :count data source needs attention|[2,*] :count data sources need attention', $attention, ['count' => $attention]) }}</span>@else<span class="project-domain">{{ $item['domain'] ?: __('No domain') }}</span>@endif</span>
        </div>
        <span class="project-card-status source-status status-{{ $item['status'] === 'empty' ? 'pending' : $item['status'] }}"><span class="status-dot" aria-hidden="true"></span>{{ $statusLabels[$item['status']] }}</span>
        @unless($customising)<a class="text-link project-card-open" href="{{ $projectUrl }}">{{ __('Open project') }} <span aria-hidden="true">→</span></a>@endunless
    </header>
    @if($hasPanel)
    <div class="project-card-body">
        <div class="card-metrics">
            @foreach($item['cards'] as $column)
            @include('metribay::partials/card-metric', ['cell' => $item['summary'][$column], 'column' => $column, 'label' => $columnLabels[$column], 'first' => $loop->first, 'last' => $loop->last, 'projectId' => $item['id']])
            @endforeach
            @if($addable)
            <div class="add-metric">
                <h4>{{ __('Add a metric') }}</h4>
                <div class="add-chips">@foreach($addable as $column)<button type="button" class="add-chip" wire:click="editCard({{ $item['id'] }}, 'add', '{{ $column }}')">+ {{ $columnLabels[$column] }}</button>@endforeach</div>
            </div>
            @endif
        </div>
        @if($item['findings'] || $item['findings_checked'] || $item['channels'] || $pages || $suggestion)
        <aside class="card-details" aria-label="{{ __('More about :name', ['name' => $item['name']]) }}">
            @if($item['findings'] || $item['findings_checked'])
            <section><h3>{{ __('Recent findings') }}</h3>
            @if($item['findings'])
            <ul class="card-findings">
                @foreach($item['findings'] as $finding)
                <li><strong>{{ $finding['title'] }}</strong><span>{{ $finding['evidence'] }}</span><a class="text-link" href="{{ $finding['anchor'] === 'hidden-charts' ? route('metribay.projects.edit', $routeParams).'#hidden-charts' : route('metribay.projects.show', $routeParams + $finding['period']).'#'.$finding['anchor'] }}">{{ __('Open') }} <span aria-hidden="true">→</span></a></li>
                @endforeach
            </ul>
            @else
            <p class="card-quiet">{{ __('No significant changes in the data we checked.') }}</p>
            @endif
            </section>
            @endif
            @if($item['channels'])
            @php $shared = collect($item['channels'])->filter(fn ($row) => $row['share'] !== null)->values(); @endphp
            <section><h3>{{ __('Where visits came from') }}</h3>
                @if($shared->isNotEmpty())<div class="channel-bar" aria-hidden="true">@foreach($shared as $row)<span class="channel-swatch channel-{{ min($loop->iteration, 6) }}" style="--share: {{ round(100 * $row['share'], 1) }}%"></span>@endforeach</div>@endif
                <ul class="card-channels">@foreach($item['channels'] as $row)<li title="{{ \Illuminate\Support\Number::format($row['value'], 0, locale: app()->getLocale()) }}"><span class="channel-swatch channel-{{ min($loop->iteration, 6) }}" aria-hidden="true"></span>{{ $row['label'] }} @if($row['share'] !== null){{ \Illuminate\Support\Number::percentage(100 * $row['share'], 0, locale: app()->getLocale()) }}@else<span data-metric-number="{{ $row['value'] }}" data-unit="count">{{ \Illuminate\Support\Number::format($row['value'], 0, locale: app()->getLocale()) }}</span>@endif</li>@endforeach</ul>
            </section>
            @endif
            @if($pages)
            <section><h3>{{ __('Top pages') }}</h3><ol class="card-pages">
                @foreach($pages as $row)<li><span class="card-page-label" title="{{ $row['label'] }}">{{ $row['label'] }}</span><span data-metric-number="{{ $row['value'] }}" data-unit="count">{{ \Illuminate\Support\Number::format($row['value'], 0, locale: app()->getLocale()) }}</span></li>@endforeach
            </ol></section>
            @endif
            @if($suggestion)@include('metribay::partials/card-suggestion', ['projectId' => $item['id']])@endif
        </aside>
        @endif
    </div>
    @else
    @if(!count($item['sources']) && !empty($item['managed']))
    <p class="row-empty project-card-empty">{{ trans_choice('{0} No data sources|{1} :count data source|[2,*] :count data sources', count($item['managed']), ['count' => count($item['managed'])]) }} · {{ implode(', ', array_column($item['managed'], 'label')) }}</p>
    @elseif(!$suggestion)
    <p class="row-empty project-card-empty">{{ count($item['sources']) ? __('No data for this period') : __('No data sources yet.') }}</p>
    @endif
    @if($suggestion)<div class="project-card-body is-empty">@include('metribay::partials/card-suggestion', ['projectId' => $item['id']])</div>@endif
    @endif
</article>
@endforeach
@if($canEdit ?? false)<a class="add-project-card" href="{{ route('metribay.projects.create', $workspace->slug) }}">@include('metribay::partials/icon', ['name'=>'plus']) {{ __('Add another project') }}</a>@endif
</div>
