{{-- Customise controls on one chart of the project page: move it within its group, choose large, small or number,
     or hide it. Changes are saved for everyone in the workspace (ProjectCharts). --}}
@if(($customising ?? false) && isset($groupKey))
@php
    $chartName = __($metric['label'] ?? $metric['key']);
    $current = $card['size'] ?? null;
@endphp
<div class="chart-edit" role="group" aria-label="{{ __('Arrange :chart', ['chart' => $chartName]) }}">
    @if(!($lineItem ?? false))
    <span class="edit-buttons">
        <button type="button" class="icon-button" wire:click="moveChart('{{ $groupKey }}', '{{ $metric['key'] }}', -1)" @disabled($first ?? true) aria-label="{{ __('Move :metric earlier', ['metric' => $chartName]) }}">←</button>
        <button type="button" class="icon-button" wire:click="moveChart('{{ $groupKey }}', '{{ $metric['key'] }}', 1)" @disabled($last ?? true) aria-label="{{ __('Move :metric later', ['metric' => $chartName]) }}">→</button>
    </span>
    @if(in_array($current, ['l', 's', 'n'], true))
    <span class="size-switch">
        <button type="button" wire:click="sizeChart('{{ $metric['key'] }}', 'l')" aria-pressed="{{ $current === 'l' ? 'true' : 'false' }}" aria-label="{{ __('Large chart') }}" title="{{ __('Large chart') }}">L</button>
        <button type="button" wire:click="sizeChart('{{ $metric['key'] }}', 's')" aria-pressed="{{ $current === 's' ? 'true' : 'false' }}" aria-label="{{ __('Small chart') }}" title="{{ __('Small chart') }}">S</button>
        <button type="button" wire:click="sizeChart('{{ $metric['key'] }}', 'n')" aria-pressed="{{ $current === 'n' ? 'true' : 'false' }}" aria-label="{{ __('Number') }}" title="{{ __('Number') }}">N</button>
    </span>
    @endif
    @endif
    <button type="button" class="button button-quiet button-small" wire:click="hideChart('{{ $metric['key'] }}')" aria-label="{{ __('Hide :chart chart', ['chart' => $chartName]) }}">{{ __('Hide') }}</button>
</div>
@endif
