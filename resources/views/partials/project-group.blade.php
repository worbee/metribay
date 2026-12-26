@php
    $providerNames = $providerNames ?? ['ga4'=>'Google Analytics','gsc'=>'Google Search Console','bing'=>'Bing Webmaster','umami'=>'Umami Analytics','plausible'=>'Plausible','matomo'=>'Matomo','github'=>'GitHub','github_releases'=>'GitHub releases','feed'=>'RSS / Atom','sitemap'=>'Sitemap','azure_devops'=>'Azure DevOps','wporg'=>'WordPress.org','uptimerobot'=>'UptimeRobot','pagespeed'=>'PageSpeed Insights','paddle'=>'Paddle Billing','stripe'=>'Stripe','bluesky'=>'Bluesky','mastodon'=>'Mastodon','posthog'=>'PostHog','prestashop'=>'PrestaShop'];
    $groupId = 'group-'.$group['key'];
    $bodyId = $groupId.'-body';
    $multiple = count($group['sources']) > 1;
    $charts = collect($group['cards'])->whereIn('size', ['l', 's']);
    $hasPrevious = $charts->contains(fn ($card) => collect($card['metric']['previous_series'] ?? [])->contains(fn ($point) => ($point['value'] ?? null) !== null));
    $hasPageSpeed = $group['key'] === 'page_speed' && collect($group['sources'])->contains(fn ($source): bool => (bool) $source['last_success_at']);
    $compact = ($group['compact'] ?? false) && !$hasPageSpeed;
    $zeros = $group['zeros'] ?? [];
    $hasBody = !$compact && ($group['cards'] || $group['lines'] || $zeros || $group['queries'] || ($group['blocks'] ?? []) || $hasPageSpeed);
    $groupTitle = __($group['title']);
@endphp
<section @class(['project-group', 'is-half' => $group['half'], 'is-compact' => $compact]) id="{{ $groupId }}" aria-labelledby="{{ $groupId }}-heading" data-chart-group @if($hasBody) data-collapsible @endif data-group-key="{{ $group['key'] }}" wire:key="{{ $groupId }}">
    <header class="group-head">
        <div>
            <div class="group-title">
                @if($hasBody)
                <button type="button" class="group-toggle" data-group-toggle aria-expanded="true" aria-controls="{{ $bodyId }}" data-label-expanded="{{ __('Collapse :group', ['group' => $groupTitle]) }}" data-label-collapsed="{{ __('Expand :group', ['group' => $groupTitle]) }}">@include('metribay::partials/icon',['name'=>'chevron'])<span class="sr-only">{{ __('Collapse :group', ['group' => $groupTitle]) }}</span></button>
                @endif
                <h2 id="{{ $groupId }}-heading">{{ $groupTitle }}</h2>
                @if($customising ?? false)
                <span class="move-buttons">
                    <button type="button" class="icon-button" wire:click="moveGroup('{{ $group['key'] }}', -1)" @disabled($groupFirst ?? false) aria-label="{{ __('Move :name up', ['name' => $groupTitle]) }}">↑</button>
                    <button type="button" class="icon-button" wire:click="moveGroup('{{ $group['key'] }}', 1)" @disabled($groupLast ?? false) aria-label="{{ __('Move :name down', ['name' => $groupTitle]) }}">↓</button>
                </span>
                @endif
            </div>
            @if(($customising ?? false) && ($group['hidden_charts'] ?? []))
            <p class="hidden-chart-list"><span>{{ __('Hidden:') }}</span>@foreach($group['hidden_charts'] as $hiddenChart)<button type="button" class="button button-secondary button-small" wire:click="showChart('{{ $hiddenChart['key'] }}')" aria-label="{{ __('Show :chart chart', ['chart' => $hiddenChart['label']]) }}">+ {{ $hiddenChart['label'] }}</button>@endforeach</p>
            @endif
            <p class="group-sources">@foreach($group['sources'] as $source)@if(!$loop->first)<span aria-hidden="true">·</span>@endif<span class="group-source" id="source-{{ $source['id'] }}" title="{{ $source['label'] }} · {{ $source['reporting_timezone'] ?? __('Data source reporting timezone') }}@if($source['last_success_at']) · {{ __('Synced :time', ['time' => $source['last_success_at']]) }}@endif">@if($group['key'] === 'competitors'){{ $source['label'] }}@else{{ $providerNames[$source['kind']] ?? $source['kind'] }}@if($multiple && $group['key'] !== 'page_speed') · {{ $source['label'] }}@endif @endif @if(!$source['enabled'])<span class="quiet-tag">{{ __('Paused') }}</span>@elseif($source['status'] === 'pending')<span class="quiet-tag">{{ __('Importing') }}</span>@elseif($source['status'] === 'failed')<span class="quiet-tag is-warning">{{ __('Needs attention') }}</span>@endif</span>@endforeach</p>
            @if($compact)
            @if($group['lines'])@include('metribay::partials/metric-lines', ['items' => $group['lines'], 'kind' => 'empty', 'inline' => true])@endif
            @if($zeros)@include('metribay::partials/metric-lines', ['items' => $zeros, 'kind' => 'zero', 'inline' => true])@endif
            @endif
            @if($group['key'] === 'revenue' && !$compact && collect($group['sources'])->contains('kind', 'stripe'))<p class="field-hint">{{ __('Stripe: net revenue is after processing fees and includes tax, before refunds and disputes. MRR and subscribers start on the day you connected the account.') }}</p>@endif
            @if($group['key'] === 'revenue' && !$compact && collect($group['sources'])->contains('kind', 'paddle'))<p class="field-hint">{{ __('Whole Paddle account. Net revenue is after tax and fees, before refunds and chargebacks.') }}</p>@endif
            @if($group['key'] === 'competitors')@foreach($competitorOffers ?? [] as $offer)<p class="field-hint">{{ __('Want to compare Google positions too?') }} <a class="text-link" href="{{ $offer->url }}">{{ $offer->label }} →</a></p>@endforeach @endif
        </div>
    </header>
    @foreach($group['sources'] as $source)@include('metribay::partials/source-notice', ['source' => $source, 'providerName' => $providerNames[$source['kind']] ?? $source['kind']])@endforeach
    @if($hasBody)
    <div id="{{ $bodyId }}" data-group-body>
        @if($charts->isNotEmpty())
        <div class="chart-legend group-legend" aria-label="{{ __('Chart series') }}"><button type="button" wire:ignore data-chart-toggle="0" aria-pressed="true"><span class="legend-swatch"></span>{{ $period->label() }}</button>@if($hasPrevious)<button type="button" wire:ignore data-chart-toggle="1" aria-pressed="true"><span class="legend-swatch legend-swatch-previous"></span>{{ __('Previous period') }}</button>@endif @if($group['events'])<a class="legend-events" href="{{ $eventsUrl }}"><span class="legend-swatch legend-swatch-event"></span>{{ trans_choice('{1} :count event|[2,*] :count events', $group['events'], ['count' => $group['events']]) }}</a>@endif</div>
        @endif
        @if($group['key'] === 'page_speed')
            @foreach($group['sources'] as $source)@if($source['last_success_at'])@include('metribay::partials/page-speed', ['source' => $source, 'multiple' => $multiple])@endif @endforeach
        @elseif($group['cards'] || $group['lines'] || $zeros || $group['queries'] || ($group['blocks'] ?? []))
        <div class="metric-grid">
            @foreach($group['cards'] as $card)
                @include($card['size'] === 'strip' ? 'metribay::partials/metric-strip' : 'metribay::partials/metric', ['card' => $card, 'groupKey' => $group['key'], 'first' => $loop->first, 'last' => $loop->last])
            @endforeach
            @if($group['key'] === 'competitors' && !$compact)@include('metribay::partials/competitor-pages')@endif
            @if($group['queries'])@include('metribay::partials/search-queries', ['group' => $group])@endif
            @foreach($group['blocks'] ?? [] as $block)@include($block['key'] === \Metribay\Core\Services\SearchBreakdowns::BLOCK ? 'metribay::partials/search-breakdowns' : 'metribay::partials/breakdowns', ['group' => $group, 'block' => $block])@endforeach
            @if($zeros)@include('metribay::partials/metric-lines', ['items' => $zeros, 'kind' => 'zero', 'groupKey' => $group['key']])@endif
            @if($group['lines'])@include('metribay::partials/metric-lines', ['items' => $group['lines'], 'kind' => 'empty', 'groupKey' => $group['key']])@endif
        </div>
        @endif
    </div>
    @endif
</section>
