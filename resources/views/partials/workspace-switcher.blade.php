{{-- Default workspace menu. Hosts with several workspaces override this view and include workspace-menu-items at the top. --}}
@if($navigationWorkspace)
<details class="account-menu workspace-menu">
    <summary class="workspace-switch" aria-label="{{ __('Workspace menu') }}">
        <span class="workspace-name">{{ \Illuminate\Support\Facades\Route::has('metribay.workspaces') ? $navigationWorkspace->name : __('Menu') }}</span>
        @include('metribay::partials/icon', ['name' => 'chevrons'])
    </summary>
    <div class="menu-popover">
        <nav class="menu-navigation" aria-label="{{ __('Main navigation') }}">
            @include('metribay::partials/workspace-menu-items')
        </nav>
    </div>
</details>
@endif
