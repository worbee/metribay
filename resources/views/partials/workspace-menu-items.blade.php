{{-- The top of the workspace menu: workspace name and role, then the workspace pages. Expects the shared $navigationWorkspace; renders nothing without one. A host without the metribay.workspaces route has one hidden workspace, so its name and role stay out of the menu. --}}
@if($navigationWorkspace)
@php($menuOwner = auth()->check() && app(\Metribay\Core\Contracts\WorkspaceAccess::class)->allows(auth()->user(), $navigationWorkspace, 'manage_access'))
@if(\Illuminate\Support\Facades\Route::has('metribay.workspaces'))<div class="menu-identity menu-workspace-head"><strong>{{ $navigationWorkspace->name }}</strong><span>{{ $menuOwner ? __('You own this workspace') : __('You’re a member') }}</span></div>@endif
<div class="menu-section">
    <a href="{{ route('metribay.dashboard', $navigationWorkspace->slug) }}" @if(request()->routeIs('metribay.dashboard', 'metribay.projects.show', 'metribay.projects.create')) aria-current="page" @endif>@include('metribay::partials/icon', ['name' => 'overview'])<span class="menu-item-text"><span class="menu-item-label">{{ __('Overview') }}</span><span class="menu-item-description">{{ __('All projects at a glance') }}</span></span></a>
    <a href="{{ route('metribay.settings', $navigationWorkspace->slug) }}" @if(request()->routeIs('metribay.settings', 'metribay.projects.edit', 'metribay.sources.create')) aria-current="page" @endif>@include('metribay::partials/icon', ['name' => 'plug'])<span class="menu-item-text"><span class="menu-item-label">{{ __('Projects and sources') }}</span><span class="menu-item-description">{{ __('Add projects, connect data') }}</span></span></a>
    @foreach(\Metribay\Core\Support\Navigation::items('workspace', $navigationWorkspace, auth()->user()) as $item)
    <a href="{{ $item['url'] }}" @if($item['current']) aria-current="page" @endif>@include('metribay::partials/icon', ['name' => $item['icon']])<span class="menu-item-text"><span class="menu-item-label">{{ $item['label'] }}</span>@if($item['description'])<span class="menu-item-description">{{ $item['description'] }}</span>@endif</span>@if($item['status_view'])<span class="menu-item-status">@include($item['status_view'], ['navigationWorkspace' => $navigationWorkspace])</span>@endif</a>
    @endforeach
</div>
@endif
