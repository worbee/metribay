{{-- A group hidden as a whole, listed only in Customise so it can be moved or shown again. --}}
@php($groupTitle = __($group['title']))
<section class="project-group is-compact" id="group-{{ $group['key'] }}" aria-labelledby="group-{{ $group['key'] }}-heading" data-group-key="{{ $group['key'] }}" wire:key="group-{{ $group['key'] }}-hidden">
    <header class="group-head"><div>
        <div class="group-title"><h2 id="group-{{ $group['key'] }}-heading">{{ $groupTitle }}</h2>@include('metribay::partials/group-controls')</div>
        <p class="group-sources">{{ __('Hidden from this project page.') }}</p>
    </div></header>
</section>
