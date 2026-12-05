{{-- The last days of the period as small ticks: filled in the accent for a high day, in amber for a low one or an outage,
     faint for a day with missing data. The text names the latest unusual day. --}}
@php
    $formatDay = fn (string $date): string => \Carbon\CarbonImmutable::parse($date)->locale(app()->getLocale())->translatedFormat('j M');
    $latest = $strip['latest'] ?? null;
@endphp
@if($strip['days'])
<span class="unusual-strip">
    <span class="strip-days" aria-hidden="true">@foreach($strip['days'] as $day)<span @class(['strip-day', 'is-'.$day['kind'] => $day['kind'], 'is-missing' => $day['missing'] && !$day['kind']]) title="{{ $formatDay($day['date']) }}{{ $day['labels'] ? ' · '.implode(', ', $day['labels']) : '' }}"></span>@endforeach</span>
    <span class="strip-text">@if($latest){{ match ($latest['mark'] ?? $latest['kind']) { 'high' => __(':metric high on :date', ['metric' => $latest['label'], 'date' => $formatDay($latest['date'])]), 'down' => __(':metric down on :date', ['metric' => $latest['label'], 'date' => $formatDay($latest['date'])]), default => __(':metric low on :date', ['metric' => $latest['label'], 'date' => $formatDay($latest['date'])]) } }}@if($strip['count'] > 1)<span class="strip-count"> · {{ trans_choice('{1} :count unusual day|[2,*] :count unusual days', $strip['count'], ['count' => $strip['count']]) }}</span>@endif@endif</span>
</span>
@endif
