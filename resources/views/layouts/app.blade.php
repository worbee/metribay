<!DOCTYPE html>
@php($accountTheme = auth()->check() ? \Metribay\Core\Services\UserPreferences::get(auth()->user(), 'theme') : 'system')
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ $accountTheme === 'dark' ? 'dark' : 'light' }}" @auth data-density="{{ \Metribay\Core\Services\UserPreferences::get(auth()->user(), 'density') }}" @endauth>
<head>@include('metribay::partials/head')</head>
<body>
<a class="skip-link" href="#main">{{ __('Skip to content') }}</a>
<header class="app-header">
    <div class="app-header-inner">
        @include('metribay::partials/brand', ['brandHref' => $navigationWorkspace ? route('metribay.dashboard', $navigationWorkspace->slug) : route('metribay.home')])
        @include('metribay::partials/workspace-switcher')
        <div class="header-right">
            @include('metribay::partials/theme-menu')
            @include('metribay::partials/help-button')
            @php($accountEnabled = config('metribay.account_enabled', true))
            @php($personalItems = \Metribay\Core\Support\Navigation::items('account', $navigationWorkspace, auth()->user()))
            @if($accountEnabled || $personalItems)
            <details class="account-menu">
                <summary class="user-avatar" aria-label="{{ $accountEnabled ? __('Profile menu') : __('Main navigation') }}">@if($accountEnabled){{ mb_strtoupper(mb_substr(auth()->user()?->name ?? 'M', 0, 1)) }}@else @include('metribay::partials/icon', ['name' => 'overview']) @endif</summary>
                <div class="menu-popover">
                    @if($accountEnabled)<div class="menu-identity"><strong>{{ auth()->user()?->name }}</strong><span>{{ auth()->user()?->email }}</span></div>@endif
                    <nav class="menu-navigation" aria-label="{{ __('Account') }}">
                        <div class="menu-section">
                            @if($accountEnabled)<a href="{{ route('metribay.profile') }}" @if(request()->routeIs('metribay.profile')) aria-current="page" @endif>@include('metribay::partials/icon', ['name' => 'user'])<span class="menu-item-text"><span class="menu-item-label">{{ __('Profile and preferences') }}</span><span class="menu-item-description">{{ __(config('metribay.profile_description', 'Name, language and look')) }}</span></span></a>@endif
                            @foreach($personalItems as $item)
                            <a href="{{ $item['url'] }}" @if($item['current']) aria-current="page" @endif>@include('metribay::partials/icon', ['name' => $item['icon']])<span class="menu-item-text"><span class="menu-item-label">{{ $item['label'] }}</span>@if($item['description'])<span class="menu-item-description">{{ $item['description'] }}</span>@endif</span>@if($item['status_view'])<span class="menu-item-status">@include($item['status_view'], ['navigationWorkspace' => $navigationWorkspace])</span>@endif</a>
                            @endforeach
                        </div>
                        @include('metribay::partials/help-menu')
                    </nav>
                    @if($accountEnabled)<form class="menu-signout" method="POST" action="{{ route('logout') }}">@csrf<button type="submit">@include('metribay::partials/icon', ['name' => 'logout']) {{ __('Sign out') }}</button></form>@endif
                </div>
            </details>
            @endif
        </div>
    </div>
</header>
@if(config('metribay.demo.enabled'))
<aside class="demo-banner" aria-label="{{ __('Demo') }}">
    <div class="demo-banner-inner">
        @include('metribay::partials/icon', ['name' => 'info'])
        <p>{{ __('This is a demo with fictional data. Changes are turned off.') }}</p>
        <div class="demo-banner-actions">
            <a class="button button-primary button-small" href="{{ config('metribay.demo.trial_url') }}">{{ __('Start a 14-day trial') }}</a>
            <a class="button button-secondary button-small" href="{{ config('metribay.demo.source_url') }}">{{ __('Self-host it') }}</a>
        </div>
    </div>
</aside>
@endif
<main id="main" class="app-main" tabindex="-1">
    @include('metribay::partials/flash')
    @hasSection('content') @yield('content') @else {{ $slot ?? '' }} @endif
</main>
<footer class="app-footer"><span>Metribay · {{ ($edition ?? config('metribay.edition')) === 'cloud' ? 'Cloud' : __('Personal edition') }}</span><span>{{ __('Missing data stays missing.') }}</span><a href="{{ $marketingUrl ?? config('metribay.marketing_url', 'https://metribay.com') }}">metribay.com @include('metribay::partials/icon', ['name' => 'arrow-up-right'])</a>@include('metribay::partials/privacy-link')</footer>
@include('metribay::partials/scripts')
</body>
</html>
