{{-- Customise controls beside a group's title: move it on the page and, for the host's group, hide it as a whole.
     A host view includes this with $groupTitle. Changes are saved for everyone in the workspace (ProjectCharts). --}}
<span class="move-buttons">
    <button type="button" class="icon-button" wire:click="moveGroup('{{ $group['key'] }}', -1)" @disabled($groupFirst ?? false) aria-label="{{ __('Move :name up', ['name' => $groupTitle]) }}">↑</button>
    <button type="button" class="icon-button" wire:click="moveGroup('{{ $group['key'] }}', 1)" @disabled($groupLast ?? false) aria-label="{{ __('Move :name down', ['name' => $groupTitle]) }}">↓</button>
</span>
@if($group['key'] === \Metribay\Core\Metrics\ProjectLayout::HOST_GROUP)
@if($group['hidden'] ?? false)
<button type="button" class="button button-secondary button-small" wire:click="showGroup('{{ $group['key'] }}')" aria-label="{{ __('Show :group', ['group' => $groupTitle]) }}">{{ __('Show') }}</button>
@else
<button type="button" class="button button-quiet button-small" wire:click="hideGroup('{{ $group['key'] }}')" aria-label="{{ __('Hide :group', ['group' => $groupTitle]) }}">{{ __('Hide') }}</button>
@endif
@endif
