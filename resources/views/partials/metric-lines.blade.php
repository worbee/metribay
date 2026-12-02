@php
    // One line per group for charts with nothing to draw: no data at all (unknown), or zero on every recorded day (a measurement).
    $zero = ($kind ?? 'empty') === 'zero';
@endphp
<div @class(['metric-line', 'is-zero' => $zero, 'is-inline' => $inline ?? false])><b>{{ $zero ? __('Zero all period') : __('No data for this period') }}</b>
    <ul class="metric-line-items">@foreach($items as $item)
        @php($itemId = 'chart-'.$item['source']['id'].'-'.$item['metric']['key'])
        @php($known = $zero ? (int) ($item['metric']['coverage']['known'] ?? 0) : 0)
        @php($total = $zero ? (int) ($item['metric']['coverage']['total'] ?? 0) : 0)
        <li id="{{ $itemId }}" wire:key="{{ $itemId }}"><span id="{{ $itemId }}-label">{{ __($item['metric']['label'] ?? $item['metric']['key']) }}</span>@if($item['label'])<span class="metric-source">{{ $item['label'] }}</span>@endif @if($zero && $known < $total)<span class="coverage-gap">{{ __(':known/:total days recorded', ['known' => $known, 'total' => $total]) }}</span>@endif @include('metribay::partials/chart-hide', ['metric' => $item['metric'], 'sourceId' => $item['source']['id']])</li>
    @endforeach</ul>
</div>
