@php
    // Top pages, countries and devices from Search Console and Bing: a tab per dimension, a panel per data source.
    // It reuses the Top queries behaviour (data-query-*), like the audience breakdowns.
    $blockKey = $block['key'];
    $blockId = 'breakdown-'.$blockKey;
    $labels = \Metribay\Core\Services\SearchBreakdowns::DIMENSION_LABELS;
    $dimensions = $block['dimensions'];
    $reports = $block['reports'];
    $blockTitle = $dimensions === ['page'] ? __('Top pages') : __(\Metribay\Core\Services\SearchBreakdowns::LABEL);
    $locale = app()->getLocale();
    $top = \Metribay\Core\Services\SearchBreakdowns::TOP;
    $sourcesById = collect($group['sources'])->keyBy('id');
    // Search Console first, as in Top queries.
    uksort($reports, fn (int $a, int $b): int => [array_search($sourcesById->get($a)['kind'], \Metribay\Core\Services\ProviderCatalog::QUERY_PROVIDERS, true), $a] <=> [array_search($sourcesById->get($b)['kind'], \Metribay\Core\Services\ProviderCatalog::QUERY_PROVIDERS, true), $b]);
    $firstReports = reset($reports);
    $defaultView = collect($dimensions)->first(fn ($dimension) => isset($firstReports[$dimension])) ?? $dimensions[0];
    $kinds = collect(array_keys($reports))->map(fn ($id) => $sourcesById->get($id)['kind'])->countBy();
    $sourceNames = collect(array_keys($reports))->mapWithKeys(fn ($id) => [$id => ($providerNames[$sourcesById->get($id)['kind']] ?? $sourcesById->get($id)['kind']).($kinds[$sourcesById->get($id)['kind']] > 1 ? ' · '.$sourcesById->get($id)['label'] : '')])->all();
    $itemHeadings = ['page' => __('Page'), 'country' => __('Country'), 'device' => __('Device')];
    $explanations = [
        'page' => __('Pages shown in search results, most clicks first. Each page is counted on its own, so together they can exceed the site’s total.'),
        'country' => __('Where people searched from, most clicks first.'),
        'device' => __('The kind of device people searched on, most clicks first.'),
    ];
    $number = fn (float $value): string => \Illuminate\Support\Number::format($value, locale: $locale);
    $percent = fn (float $share): string => \Illuminate\Support\Number::format(100 * $share, maxPrecision: 100 * $share < 10 ? 1 : 0, locale: $locale).'%';
    $date = fn (string $value, bool $year = false): string => \Carbon\CarbonImmutable::parse($value)->translatedFormat($year ? 'j M Y' : 'j M');
@endphp
<section class="metric query-block breakdown-block span-6" id="{{ $blockId }}" aria-labelledby="{{ $blockId }}-heading" data-query-block wire:key="{{ $blockId }}">
    <div class="query-head">
        <h3 id="{{ $blockId }}-heading">{{ $blockTitle }}</h3>
        @if(count($reports) > 1)
        <div class="segmented" role="group" aria-label="{{ __('Data source') }}">@foreach($sourceNames as $sourceId => $sourceName)<button type="button" data-query-source="{{ $sourceId }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $sourceName }}</button>@endforeach</div>
        @endif
        @if(count($dimensions) > 1)
        <div class="segmented" role="tablist" aria-label="{{ $blockTitle }}">@foreach($dimensions as $dimension)<button type="button" role="tab" id="{{ $blockId }}-tab-{{ $dimension }}" data-query-view="{{ $dimension }}" aria-selected="{{ $dimension === $defaultView ? 'true' : 'false' }}" aria-controls="{{ $blockId }}-{{ array_key_first($reports) }}-{{ $dimension }}" tabindex="{{ $dimension === $defaultView ? 0 : -1 }}">{{ __($labels[$dimension]) }} <span class="segmented-count" data-query-count>{{ $number(count($firstReports[$dimension]['rows'] ?? [])) }}</span></button>@endforeach</div>
        @endif
    </div>
    @foreach($reports as $sourceId => $byDimension)
    @php
        $source = $sourcesById->get($sourceId);
        $providerName = $providerNames[$source['kind']] ?? $source['kind'];
        $counts = array_map(fn (string $dimension): int => count($byDimension[$dimension]['rows'] ?? []), $dimensions);
    @endphp
    <div class="query-source" data-query-source-panel="{{ $sourceId }}" data-query-counts="{{ implode(',', $counts) }}" @if(!$loop->first) hidden @endif>
        @foreach($dimensions as $dimension)
        @php
            $report = $byDimension[$dimension] ?? null;
            $rows = $report['rows'] ?? [];
            $window = $report ? $date($report['start_date']).' – '.$date($report['end_date'], true) : '';
        @endphp
        <div class="query-panel" @if(count($dimensions) > 1) role="tabpanel" aria-labelledby="{{ $blockId }}-tab-{{ $dimension }}" @endif id="{{ $blockId }}-{{ $sourceId }}-{{ $dimension }}" data-query-panel="{{ $dimension }}" @if($dimension !== $defaultView) hidden @endif>
            <div class="query-caption" id="chart-{{ $sourceId }}-{{ $blockKey }}-{{ $dimension }}-label">
                <span>{{ $providerName }}@if(count($group['sources']) > 1) · {{ $source['label'] }}@endif</span>
                @if($report)
                <span aria-hidden="true">·</span>
                <span>@if($report['weeks']){{ trans_choice('{1} Weekly data: the week to :date|[2,*] Weekly data: :count weeks to :date', $report['weeks'], ['count' => $report['weeks'], 'date' => $date($report['end_date'], true)]) }}@else{{ $window }}@endif</span>
                @if($report['fallback'])<span class="query-coverage">{{ __('Breakdowns are stored for the last 7, 30 and 90 days; this shows the last :days days.', ['days' => $report['days']]) }}</span>@endif
                @if($report['partial'])<span class="partial-label" title="{{ __('The latest dates are not final yet') }}">{{ __('Partial') }}</span>@endif
                @endif
                @if($loop->first)@include('metribay::partials/chart-hide', ['metric' => ['key' => $blockKey, 'label' => $blockTitle], 'sourceId' => $sourceId])@endif
            </div>
            <p class="query-explain">{{ $explanations[$dimension] }}</p>
            @if($rows)
            <div class="table-scroll query-scroll">
                <table class="query-table">
                    <caption class="sr-only">{{ $blockTitle }} · {{ __($labels[$dimension]) }} · {{ $window }}</caption>
                    <thead><tr><th scope="col">{{ $itemHeadings[$dimension] }}</th><th scope="col" class="number">{{ __('Clicks') }}</th><th scope="col" class="number">{{ __('Impressions') }}</th><th scope="col" class="number"><abbr title="{{ __('Click-through rate') }}">{{ __('CTR') }}</abbr></th><th scope="col" class="number">{{ __('Position') }}</th></tr></thead>
                    <tbody>
                    @foreach($rows as $row)
                    <tr @if($loop->index >= $top) hidden data-query-extra @endif>
                        <th scope="row" class="query-text"><div class="query-cell">@if($row['url'])<a href="{{ $row['url'] }}" title="{{ $row['item'] }}" target="_blank" rel="noopener noreferrer nofollow">{{ $row['label'] }}</a>@else<span title="{{ $row['label'] }}">{{ $row['label'] }}</span>@endif @if($row['new'])<span class="quiet-tag">{{ __('New') }}</span>@endif</div></th>
                        <td class="number">{{ $number($row['clicks']) }}@include('metribay::partials/overview-change', ['change' => $row['change'], 'days' => $report['days'], 'polarity' => 'up', 'title' => null])</td>
                        <td class="number">{{ $number($row['impressions']) }}</td>
                        <td class="number">{{ $row['ctr'] === null ? '—' : $percent($row['ctr']) }}</td>
                        <td class="number">{{ $row['position'] === null ? '—' : \Illuminate\Support\Number::format($row['position'], 1, locale: $locale) }}@include('metribay::partials/position-change', ['change' => $row['position_change']])</td>
                    </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if(count($rows) > $top)<button type="button" class="text-link query-more" data-query-more data-label-more="{{ __('Show all :count', ['count' => $number(count($rows))]) }}" data-label-less="{{ __('Show top :count', ['count' => $top]) }}" aria-expanded="false">{{ __('Show all :count', ['count' => $number(count($rows))]) }}</button>@endif
            @elseif($report)
            <p class="query-empty">{{ __('Nothing was recorded in this period.') }}</p>
            @elseif($source['kind'] === 'bing' && $dimension !== 'page')
            <p class="query-empty">{{ __('Bing reports pages only, not countries or devices.') }}</p>
            @else
            <p class="query-empty">{{ __(':provider has not reported this yet.', ['provider' => $providerName]) }}</p>
            @endif
        </div>
        @endforeach
    </div>
    @endforeach
</section>
