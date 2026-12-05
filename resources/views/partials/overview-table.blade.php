{{-- The table for many projects: an All projects row, the unusual days of each project and the columns the
     workspace chose. In Customise mode, arrows order the rows and columns. --}}
@php
    $addable = $customising ? array_values(array_diff($presentColumns, $columns)) : [];
    $showStrip = $days >= 7;
    $colspan = max(1, count($columns)) + ($showStrip ? 1 : 0);
@endphp
<div class="overview-table-wrap">
<table @class(['overview-table', 'is-customising' => $customising])>
    <caption class="sr-only">{{ __('Projects with their headline metrics: :period', ['period' => $period->label()]) }}</caption>
    <thead><tr>
        <th scope="col" class="project-column">{{ __('Project') }}</th>
        @if($showStrip)<th scope="col" class="strip-column">{{ __('Last :count days', ['count' => min(30, $days)]) }}</th>@endif
        @forelse($columns as $column)
        <th scope="col"><span class="column-label">{{ $columnLabels[$column] }}</span>
            @if($customising)<span class="edit-buttons">
                <button type="button" class="icon-button" wire:click="editColumn('left', '{{ $column }}')" @disabled($loop->first) aria-label="{{ __('Move :metric earlier', ['metric' => $columnLabels[$column]]) }}">←</button>
                <button type="button" class="icon-button" wire:click="editColumn('right', '{{ $column }}')" @disabled($loop->last) aria-label="{{ __('Move :metric later', ['metric' => $columnLabels[$column]]) }}">→</button>
                <button type="button" class="icon-button" wire:click="editColumn('remove', '{{ $column }}')" aria-label="{{ __('Remove :metric', ['metric' => $columnLabels[$column]]) }}">✕</button>
            </span>@endif
        </th>
        @empty
        <th scope="col">{{ __('Data sources') }}</th>
        @endforelse
        @if($addable && count($columns) < \Metribay\Core\Services\ProjectIndex::MAX_COLUMNS)
        <th scope="col" class="add-column-cell"><details class="add-metric">
            <summary class="button button-secondary button-small">@include('metribay::partials/icon', ['name'=>'plus']) {{ __('Add a column') }}</summary>
            <div class="add-menu">@foreach($addable as $column)<button type="button" wire:click="editColumn('add', '{{ $column }}')">{{ $columnLabels[$column] }}</button>@endforeach</div>
        </details></th>
        @endif
    </tr></thead>
    <tbody>
    @if($totals)
    <tr class="totals-row">
        <th scope="row" class="project-cell"><span class="project-cell-text"><strong>{{ __('All projects') }}</strong><span class="project-meta">{{ trans_choice('{1} :count project|[2,*] :count projects', count($projects), ['count' => count($projects)]) }}</span></span></th>
        @if($showStrip)<td class="strip-cell">@include('metribay::partials/unusual-strip', ['strip' => $totals['strip']])</td>@endif
        @foreach($columns as $column)
        @php $total = $totals['cells'][$column] ?? null; @endphp
        <td data-label="{{ $columnLabels[$column] }}">
            @if($column === 'uptime' && $total)<span @class(['overview-cell', 'uptime-down' => $total['down']])><span class="cell-reading"><strong class="cell-value">{{ $total['up'] }}/{{ $total['total'] }}</strong><span class="cell-secondary">{{ __('monitors up') }}</span></span></span>
            @elseif($total)@include('metribay::partials/overview-cell', ['cell' => $total, 'column' => $column, 'days' => $days, 'sparkWidth' => 96])
            @else<span class="cell-none" aria-hidden="true">·</span>@endif
        </td>
        @endforeach
        @if($addable && count($columns) < \Metribay\Core\Services\ProjectIndex::MAX_COLUMNS)<td></td>@endif
    </tr>
    @endif
    @foreach ($projects as $item)
    @php
        $projectUrl = route('metribay.projects.show', ['workspace'=>$workspace->slug,'project'=>$item['id'], ...$period->query()]);
        $attention = collect($item['sources'])->concat($item['managed'] ?? [])->whereIn('status', ['failed','delayed'])->count();
    @endphp
    <tr @class(['project-row', 'needs-attention' => $attention]) data-project-name="{{ mb_strtolower($item['name'].' '.($item['domain'] ?? '')) }}" @unless($customising) data-row-href="{{ $projectUrl }}" @endunless wire:key="project-{{ $item['id'] }}">
        <th scope="row" class="project-cell">
            @if($customising)<span class="move-buttons">
                <button type="button" class="icon-button" wire:click="moveProject({{ $item['id'] }}, -1)" @disabled($loop->first) aria-label="{{ __('Move :name up', ['name' => $item['name']]) }}">↑</button>
                <button type="button" class="icon-button" wire:click="moveProject({{ $item['id'] }}, 1)" @disabled($loop->last) aria-label="{{ __('Move :name down', ['name' => $item['name']]) }}">↓</button>
            </span>@endif
            <span class="project-dot source-status status-{{ $item['status'] === 'empty' ? 'pending' : $item['status'] }}" title="{{ $statusLabels[$item['status']] }}"><span class="status-dot" aria-hidden="true"></span><span class="sr-only">{{ $statusLabels[$item['status']] }}</span></span>
            <span class="project-cell-text">
                <a class="project-link" href="{{ $projectUrl }}">@if($item['domain'])<img class="project-favicon" src="{{ route('metribay.projects.favicon', ['workspace'=>$workspace->slug, 'project'=>$item['id'], 'v'=>substr(hash('sha256', $item['domain']), 0, 12)]) }}" width="20" height="20" alt="" loading="lazy" decoding="async">@endif<span>{{ $item['name'] }}</span></a>
                <span class="project-meta">@if($attention)@php $attentionText = trans_choice('{1} :count data source needs attention|[2,*] :count data sources need attention', $attention, ['count' => $attention]); @endphp<span class="project-attention" title="{{ $attentionText }}">{{ $attentionText }}</span>@else<span class="project-domain">{{ $item['domain'] ?: __('No domain') }}</span>@endif<span class="project-details-link" aria-hidden="true">{{ __('View project details') }}</span></span>
            </span>
        </th>
        @if(!count($item['sources']) && !empty($item['managed']))
        <td class="row-empty" colspan="{{ $colspan }}"><span>{{ trans_choice('{0} No data sources|{1} :count data source|[2,*] :count data sources', count($item['managed']), ['count' => count($item['managed'])]) }} · {{ implode(', ', array_column($item['managed'], 'label')) }}</span></td>
        @elseif(!count($item['sources']))
        <td class="row-empty" colspan="{{ $colspan }}"><span>{{ trans_choice('{0} No data sources|{1} :count data source|[2,*] :count data sources', 0) }}</span>@if($canEdit ?? false)<a class="text-link" href="{{ route('metribay.sources.create',['workspace'=>$workspace->slug,'project'=>$item['id']]) }}">{{ __('Add data source') }}</a>@endif</td>
        @else
        @if($showStrip)<td class="strip-cell">@include('metribay::partials/unusual-strip', ['strip' => $item['strip']])</td>@endif
        @foreach($columns as $column)
        <td data-label="{{ $columnLabels[$column] }}">@include('metribay::partials/overview-cell', ['cell' => $item['summary'][$column] ?? null, 'column' => $column, 'days' => $days, 'sparkWidth' => 96])</td>
        @endforeach
        @endif
        @if($addable && count($columns) < \Metribay\Core\Services\ProjectIndex::MAX_COLUMNS)<td></td>@endif
    </tr>
    @endforeach
    </tbody>
</table>
</div>
