{{-- What to connect next on a project card (ProjectSuggestions). "Not now" hides it for this project. --}}
<div class="card-suggestion">
    <strong>{{ __($suggestion['title']) }}</strong>
    <p>{{ __($suggestion['body']) }}</p>
    <div class="suggestion-actions">
        <a class="button button-outline button-small" href="{{ route($suggestion['route'] ?? 'metribay.sources.create', $routeParams).($suggestion['group'] ? '#provider-group-'.$suggestion['group'] : '') }}">{{ __($suggestion['action']) }}</a>
        <button type="button" class="button button-quiet button-small" wire:click="dismissSuggestion({{ $projectId }}, '{{ $suggestion['key'] }}')">{{ __('Not now') }}</button>
    </div>
</div>
