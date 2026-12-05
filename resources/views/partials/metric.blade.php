@php
    // One chart per metric. Several sources become pills (ProjectLayout::combined): every pill's numbers and chart are
    // rendered and the others stay hidden, so switching needs no request.
    $size = $card['size'];
    $key = $card['metric']['key'];
    $chartId = 'chart-'.$card['source']['id'].'-'.$key;
    $metricLabel = __($card['metric']['label'] ?? $key);
    $title = ($short ?? false) && isset(\Metribay\Core\Metrics\ProjectLayout::SHORT_LABELS[$key]) ? __(\Metribay\Core\Metrics\ProjectLayout::SHORT_LABELS[$key]) : $metricLabel;
    $variants = $card['variants'] ?? [];
    $default = $card['default'] ?? 0;
    $rule = $card['rule'] ?? null;
    // The same visits counted by another tool, named beside the one shown.
    $othersFor = fn (int $shown): array => collect($variants)->except($shown)->filter(fn ($variant) => ($variant['metric']['value'] ?? null) !== null)
        ->map(fn ($variant) => __(':tool counted :value', ['tool' => $variant['label'], 'value' => \Illuminate\Support\Number::format((float) $variant['metric']['value'], 0, locale: app()->getLocale())]))->values()->all();
    // N is a number on its own; the page speed tiles keep a small trend line under theirs.
    $numberOnly = $size === 'n' && empty($card['spark']);
    $single = ['metric' => $card['metric'], 'source' => $card['source'], 'size' => $size, 'key' => $key, 'chartId' => $chartId, 'variantId' => $chartId, 'variants' => [], 'rule' => null, 'others' => [], 'numberOnly' => $numberOnly];
    $singlePartial = collect(array_slice($card['metric']['series'] ?? [], 0, -1))->contains(fn($point) => !empty($point['partial']));
@endphp
<section @class(['metric', 'metric-'.$size, 'span-'.($card['span'] ?? 'auto'), 'metric-solo' => $card['solo'] ?? false, 'has-pills' => $variants]) @if(($card['rows'] ?? 1) > 1) style="--rows: {{ $card['rows'] }}" @endif aria-labelledby="{{ $chartId }}-label" wire:key="{{ $chartId }}" @if($variants) data-variant-card="{{ $chartId }}" @endif>
    <div class="metric-head">
        <div class="metric-top"><h3 id="{{ $chartId }}-label" @if($title !== $metricLabel) aria-label="{{ $metricLabel }}" @endif>{{ $title }}</h3>@if(!empty($card['label']))<span class="metric-source">{{ $card['label'] }}</span>@endif @if(!$variants && $singlePartial)<span class="partial-label" title="{{ __('Some dates or the current reporting day are incomplete') }}">{{ __('Partial') }}</span>@endif</div>
        @include('metribay::partials/chart-edit', ['metric' => $card['metric']])
        @if($variants)
        <div class="metric-pills" role="group" aria-label="{{ __('Data source for :metric', ['metric' => $metricLabel]) }}">@foreach($variants as $index => $variant)<button type="button" data-variant="{{ $variant['key'] }}" aria-pressed="{{ $index === $default ? 'true' : 'false' }}">{{ $variant['label'] }}</button>@endforeach</div>
        @else
        @include('metribay::partials/metric-variant', $single + ['part' => 'head'])
        @endif
    </div>
    @if($variants)
    @foreach($variants as $index => $variant)
    @php $variantData = ['metric' => $variant['metric'], 'source' => $variant['source'], 'size' => $size, 'key' => $key, 'chartId' => $chartId, 'variantId' => $chartId.'-'.$variant['key'], 'variants' => $variants, 'rule' => $rule, 'others' => $rule === 'pick' ? $othersFor($index) : [], 'numberOnly' => $numberOnly]; @endphp
    <div class="metric-variant" data-variant-panel="{{ $variant['key'] }}" @if($index !== $default) hidden @endif>
        <div class="metric-head">@include('metribay::partials/metric-variant', $variantData + ['part' => 'head'])</div>
        @include('metribay::partials/metric-variant', $variantData + ['part' => 'body'])
    </div>
    @endforeach
    @else
    @include('metribay::partials/metric-variant', $single + ['part' => 'body'])
    @endif
</section>
