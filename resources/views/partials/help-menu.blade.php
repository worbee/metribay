{{-- The help section, shared by the ? button and the account menu. Optional: $helpHeading (default true) shows the "Help" label. --}}
@php($helpDocsUrl = \Metribay\Core\Support\Docs::currentUrl())
@php($helpSupport = config('metribay.support_email'))
<div class="menu-section menu-help">
    @if($helpHeading ?? true)<p class="menu-section-label">{{ __('Help') }}</p>@endif
    @if($helpDocsUrl)<a href="{{ $helpDocsUrl }}" target="_blank" rel="noopener">@include('metribay::partials/icon', ['name' => 'book'])<span class="menu-item-text"><span class="menu-item-label">{{ __('Docs for this page') }}</span></span>@include('metribay::partials/icon', ['name' => 'arrow-up-right', 'iconClass' => 'menu-item-external'])</a>@endif
    <a href="{{ \Metribay\Core\Support\Docs::url() }}" target="_blank" rel="noopener">@include('metribay::partials/icon', ['name' => 'books'])<span class="menu-item-text"><span class="menu-item-label">{{ __('All docs') }}</span></span>@include('metribay::partials/icon', ['name' => 'arrow-up-right', 'iconClass' => 'menu-item-external'])</a>
    @foreach(\Metribay\Core\Support\Navigation::items('help', $navigationWorkspace ?? null, auth()->user()) as $item)
    <a href="{{ $item['url'] }}" @if($item['current']) aria-current="page" @endif>@include('metribay::partials/icon', ['name' => $item['icon']])<span class="menu-item-text"><span class="menu-item-label">{{ $item['label'] }}</span></span></a>
    @endforeach
    @if($helpSupport)<a href="mailto:{{ $helpSupport }}">@include('metribay::partials/icon', ['name' => 'mail'])<span class="menu-item-text"><span class="menu-item-label">{{ __('Contact support') }}</span></span></a>@endif
</div>
