{{-- The numbers of one metric from one source, or from all its sources added up (ProjectLayout::combined). $part is
     "head" (value, change, previous period) or "body" (chart and daily values). --}}
@php
    $metricValue = $metric['value'] ?? null;
    $metricUnit = $metric['unit'] ?? 'count';
    $currency = $metric['context']['currency'] ?? null;
    $metricLabel = __($metric['label'] ?? $key);
    $statusNames = [0=>__('Paused'),1=>__('Not checked yet'),2=>__('Up'),8=>__('Seems down'),9=>__('Down')];
    $series = $metric['series'] ?? [];
    $previousSeries = $size === 'n' ? [] : ($metric['previous_series'] ?? []);
    $known = (int) ($metric['coverage']['known'] ?? 0);
    $total = (int) ($metric['coverage']['total'] ?? count($series));
    $hasData = collect($series)->contains(fn($point) => ($point['value'] ?? null) !== null);
    // A single day (yesterday) is a number, not a line.
    $drawChart = $hasData && count($series) > 1;
    $snapshot = (bool) ($metric['snapshot'] ?? false);
    // Today's incomplete value is drawn in the chart; the badge is for earlier incomplete dates only.
    $earlierPartial = collect(array_slice($series, 0, -1))->contains(fn($point) => !empty($point['partial']));
    $quality = \Metribay\Core\Metrics\ProjectLayout::quality($key, $metricValue);
    $qualityNames = ['good'=>__('Good'),'needs-improvement'=>__('Needs improvement'),'poor'=>__('Poor')];
    $chartEvents = $size !== 'n' ? array_values(array_filter($source['events'] ?? [], fn($event) => in_array($event['date'], array_column($series, 'date'), true))) : [];
    $ariaLabel = __(':metric by reporting date. :known of :total days available. Missing dates are gaps.', ['metric' => $metricLabel, 'known' => $known, 'total' => $total]);
    $chartConfig = ['ariaLabel'=>$ariaLabel, 'label'=>$metricLabel, 'unit'=>$metricUnit, 'currency'=>$currency, 'series'=>$currency ? array_map(fn ($point) => ($point['context']['currency'] ?? null) === $currency ? $point : array_replace($point, ['value' => null]), $series) : $series, 'previous'=>$previousSeries, 'size'=>$size, 'events'=>$chartEvents, 'eventsUrl'=>$eventsUrl ?? null];
    $formatted = $metricValue !== null && !in_array($metricUnit, ['count', 'lines', 'status'], true) ? \Metribay\Core\Metrics\ProjectLayout::format((float) $metricValue, $metricUnit) : null;
    $previousTotal = $size === 'l' && !$snapshot ? ($metric['previous'] ?? null) : null;
@endphp
@if($part === 'head')
        @if($earlierPartial && !empty($variants))<p class="metric-previous"><span class="partial-label" title="{{ __('Some dates or the current reporting day are incomplete') }}">{{ __('Partial') }}</span></p>@endif
        <div class="metric-value-row">
            <strong class="metric-value">@if ($metricValue === null)<span class="missing-value" aria-label="{{ __('No period total available') }}">—</span>@elseif ($metricUnit === 'status'){{ $statusNames[(int)$metricValue] ?? __('Unknown') }}@elseif($currency){{ \Illuminate\Support\Number::currency((float) $metricValue, $currency, locale: app()->getLocale()) }}@elseif($formatted){{ $formatted[0] }}@if($formatted[1])<small>{{ $formatted[1] }}</small>@endif @else<span data-metric-number="{{ $metricValue }}" data-unit="{{ $metricUnit }}">{{ \Illuminate\Support\Number::format((float)$metricValue, fmod((float)$metricValue, 1) !== 0.0 ? 1 : 0, locale: app()->getLocale()) }}</span>@endif</strong>
            @if($quality)<span class="quality quality-{{ $quality }}">{{ $qualityNames[$quality] }}</span>@endif
            @if($snapshot)@include('metribay::partials/snapshot-change', ['metric' => $metric])
            @elseif($metricUnit !== 'status')@include('metribay::partials/overview-change', ['change' => $metric['change'] ?? null, 'days' => $days, 'polarity' => \Metribay\Core\Metrics\ProjectLayout::polarity($key)])@endif
        </div>
        @if($previousTotal !== null)<p class="metric-previous">{{ __(':value in the previous :days days', ['value' => $currency ? \Illuminate\Support\Number::currency((float) $previousTotal, $currency, locale: app()->getLocale()) : \Illuminate\Support\Number::format((float) $previousTotal, fmod((float) $previousTotal, 1) !== 0.0 ? 1 : 0, locale: app()->getLocale()), 'days' => $days]) }}</p>
        @elseif($metricValue === null && $hasData)<p class="metric-previous">{{ __('Daily data available · period total unavailable') }}</p>@endif
@if(($rule ?? null) === 'pick' && $others)<p class="metric-previous metric-others">{{ implode(' · ', $others) }}</p>@endif
@else
    @if ($drawChart && empty($numberOnly))
        <div class="chart-wrap" data-chart-container data-chart-config="{{ json_encode($chartConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) }}">
            <canvas data-metric-chart wire:ignore role="img" aria-label="{{ $ariaLabel }}" @if($size !== 'n') aria-describedby="{{ $variantId }}-help" @endif></canvas>
            @if($size !== 'n')<p class="sr-only" id="{{ $variantId }}-help">{{ __('Use the left and right arrow keys to inspect recorded dates. Daily values are also available in the table below.') }}</p><p class="sr-only" aria-live="polite" data-chart-announcement></p>@endif
        </div>
    @elseif(!$hasData && empty($numberOnly))
        <div class="chart-empty"><span>{{ __('No data for this period') }}</span></div>
    @endif
    <div class="metric-foot">
        @if($snapshot && empty($observedInCaption))<span>{{ !empty($metric['observed_date']) ? __('Observed :date', ['date' => \Carbon\CarbonImmutable::parse($metric['observed_date'])->translatedFormat('j M')]) : __('Latest observation') }}</span>
        @elseif(!$snapshot && $known < $total)<span class="coverage-gap">{{ __(':known/:total days recorded', ['known' => $known, 'total' => $total]) }}</span>@endif
        @if(!empty($metric['context']['collection_start']))<span>{{ __('Collection window: :start – :end', ['start' => $metric['context']['collection_start'], 'end' => $metric['context']['collection_end']]) }}</span>@endif
        @if(in_array($key, ['open_issues', 'release_downloads', 'published_urls', 'competitor_urls', 'followers', 'stars', 'active_installs', 'plugin_rating'], true))<span>{{ __('Daily snapshots · no historical backfill') }}</span>@endif
        @if($key === 'active_installs')<span>{{ __('Rounded down by WordPress.org') }}</span>@endif
        @if(in_array($key, ['ai_impressions', 'ai_clicks'], true))<span class="metric-note">{{ __('AI Overviews and AI Mode, already counted in the site’s totals. Reported since :date.', ['date' => \Carbon\CarbonImmutable::parse(\Metribay\Core\Connectors\GscConnector::AI_SINCE)->translatedFormat('j M Y')]) }}</span>@endif
        @if(in_array($key, ['profile_impressions', 'profile_clicks'], true))<span class="metric-note">{{ __('From Google to the profile, not to the website') }}</span>@endif
        @if($hasData)
        <details class="chart-table" wire:ignore.self><summary>{{ __('Daily values') }}</summary><div class="table-scroll"><table><caption class="sr-only">{{ __(':metric daily values in the data source’s reporting timezone', ['metric' => $metricLabel]) }}</caption><thead><tr><th>{{ __('Date') }}</th><th class="number">{{ __('Value') }}</th><th>{{ __('Coverage') }}</th></tr></thead><tbody>@foreach (array_reverse($series) as $point)<tr><th scope="row">{{ $point['date'] }}@if(!empty($point['context']['collection_start']))<small class="field-hint"> · {{ $point['context']['collection_start'] }} – {{ $point['context']['collection_end'] }}</small>@endif</th><td class="number">@if($point['value'] === null)—@elseif($metricUnit === 'status'){{ $statusNames[(int) $point['value']] ?? __('Unknown') }}@elseif(!empty($point['context']['currency'])){{ \Illuminate\Support\Number::currency((float) $point['value'], $point['context']['currency'], locale: app()->getLocale()) }}@else{{ \Illuminate\Support\Number::format((float)$point['value'], in_array($metricUnit, ['percent', 'ratio']) ? 3 : (fmod((float)$point['value'], 1) !== 0.0 ? 2 : 0), locale: app()->getLocale()) }}@if($metricUnit === 'percent')%@elseif($metricUnit === 'ms') ms @elseif($metricUnit === 'score')/100 @elseif($metricUnit === 'rating')/5 @endif @endif</td><td>{{ $point['value'] === null ? __('Missing') : (!empty($point['partial']) ? __('Partial') : __('Recorded')) }}</td></tr>@endforeach</tbody></table></div></details>
        @endif
    </div>
@endif
