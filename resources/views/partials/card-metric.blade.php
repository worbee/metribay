{{-- One metric box on a project card: label, the latest unusual day as a tag, the period value, its change and a
     wide calm line with missing days shaded. In Customise mode, a bar on top moves the box or removes it. --}}
@php
    $unusual = $cell['unusual'] ?? null;
    $tagDate = $unusual ? \Carbon\CarbonImmutable::parse($unusual['date'])->locale(app()->getLocale())->translatedFormat('j M') : '';
    $tag = match ($unusual['kind'] ?? null) { 'high' => __('High · :date', ['date' => $tagDate]), 'low' => __('Low · :date', ['date' => $tagDate]), 'down' => __('Down · :date', ['date' => $tagDate]), default => null };
    $isUptime = $column === 'uptime';
@endphp
<section @class(['card-metric', 'uptime-down' => $isUptime && ($cell['state'] ?? null) === 'down']) title="{{ collect($cell['parts'] ?? [])->map(fn ($part) => $part['label'].': '.$part['value'])->implode("\n") }}">
    @if($customising)
    <div class="edit-buttons">
        <button type="button" class="icon-button" wire:click="editCard({{ $projectId }}, 'left', '{{ $column }}')" @disabled($first) aria-label="{{ __('Move :metric earlier', ['metric' => $label]) }}">←</button>
        <button type="button" class="icon-button" wire:click="editCard({{ $projectId }}, 'right', '{{ $column }}')" @disabled($last) aria-label="{{ __('Move :metric later', ['metric' => $label]) }}">→</button>
        <button type="button" class="icon-button" wire:click="editCard({{ $projectId }}, 'remove', '{{ $column }}')" aria-label="{{ __('Remove :metric', ['metric' => $label]) }}">✕</button>
    </div>
    @endif
    <header>
        <h4>{{ $label }}</h4>
        @if($unusual)<span class="mark-tag is-{{ $unusual['kind'] }}">{{ $tag }}</span>@endif
    </header>
    <p class="card-metric-reading">
    @if($isUptime)
        @if($cell['value'] !== null)<strong>{{ \Illuminate\Support\Number::format($cell['value'], $cell['value'] < 100 ? 2 : 0, locale: app()->getLocale()) }}%</strong>@elseif(!$cell['total'])<span class="missing-value">—</span>@endif
        @if($cell['total'])<span class="cell-secondary">{{ $cell['up'] }}/{{ $cell['total'] }} {{ __('monitors up') }}</span>@endif
    @elseif($cell['unit'] === 'currency' && $cell['amounts'])@include('metribay::partials/money', ['amounts' => $cell['amounts']])
        @if(count($cell['amounts']) === 1)@include('metribay::partials/overview-change', ['change' => $cell['change'], 'days' => $days])@endif
    @elseif($cell['value'] === null)<span class="missing-value" aria-label="{{ __('No period total available') }}">—</span>
    @else<strong data-metric-number="{{ $cell['value'] }}" data-unit="{{ $cell['unit'] }}">{{ \Illuminate\Support\Number::format($cell['value'], 0, locale: app()->getLocale()) }}{{ $cell['unit'] === 'score' ? '/100' : '' }}</strong>@if($column === 'development' && $cell['secondary'] !== null)<span class="cell-secondary">·&#8239;{{ \Illuminate\Support\Number::format($cell['secondary'], 0, locale: app()->getLocale()) }}</span>@endif
        @include('metribay::partials/overview-change', ['change' => $cell['change'], 'days' => $days])
    @endif
    </p>
    @include('metribay::partials/sparkline', ['series' => $cell['series'] ?? [], 'marks' => $cell['marks'] ?? [], 'width' => 240, 'height' => 48, 'gaps' => true, 'baseline' => true, 'scale' => $isUptime ? [95, 100] : ($column === 'speed' ? [0, 100] : null)])
</section>
