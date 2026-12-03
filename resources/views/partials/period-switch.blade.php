{{-- Reporting period links and custom range, shared by the project page and the project overviews.
     $periodUrl(array $query): string builds a link for a period query; $rangeAction is the range form's GET target;
     $rangeHidden holds the other query values (view, sorting, group) that the range form keeps. --}}
@php
    $rangeHidden = $rangeHidden ?? [];
    [$rangeFrom, $rangeTo] = array_map(fn ($date) => $date->toDateString(), $period->window('UTC', \Carbon\CarbonImmutable::now('UTC')));
    $rangeMax = \Carbon\CarbonImmutable::now('UTC')->addDay()->toDateString();
@endphp
<nav class="period-switch" aria-label="{{ __('Reporting period') }}"><a href="{{ $periodUrl(['days' => 1]) }}" @if($period->isYesterday()) aria-current="page" @endif>{{ __('Yesterday') }}</a>@foreach(\Metribay\Core\Metrics\Period::PRESETS as $option)<a href="{{ $periodUrl(['days' => $option]) }}" @if($period->isPreset() && $period->days === $option) aria-current="page" @endif>{{ __(':days days', ['days' => $option]) }}</a>@endforeach
    <details class="range-picker" wire:ignore.self @if($period->shortened) open @endif><summary @if($period->isCustom()) aria-current="page" @endif>{{ $period->isCustom() ? $period->label() : __('Dates…') }}</summary>
        <form class="range-form" method="GET" action="{{ $rangeAction }}" aria-label="{{ __('Custom range') }}">
            @foreach($rangeHidden as $name => $value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
            <label><span>{{ __('From') }}</span><input type="date" name="from" value="{{ $rangeFrom }}" min="{{ \Metribay\Core\Metrics\Period::EARLIEST }}" max="{{ $rangeMax }}" required></label>
            <label><span>{{ __('To') }}</span><input type="date" name="to" value="{{ $rangeTo }}" min="{{ \Metribay\Core\Metrics\Period::EARLIEST }}" max="{{ $rangeMax }}" required></label>
            <button class="button button-secondary button-small" type="submit">{{ __('Apply') }}</button>
            @if($period->shortened)<p class="field-hint" role="status">{{ __('That range was longer than :days days, so it now starts on :date.', ['days' => \Metribay\Core\Metrics\Period::MAX_DAYS, 'date' => $period->from]) }}</p>@endif
            <p class="field-hint">{{ __('Up to :days days. The same number of days before is the comparison.', ['days' => \Metribay\Core\Metrics\Period::MAX_DAYS]) }}</p>
        </form>
    </details>
</nav>
