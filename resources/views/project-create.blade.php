@extends('metribay::layouts/app')
@section('title', __('Add project'))
@section('content')
@php($byName = $errors->hasAny(['name', 'domain']))
<a class="breadcrumb" href="{{ route('metribay.dashboard', $workspace->slug) }}">@include('metribay::partials/icon',['name'=>'arrow-left']) {{ __('All projects') }}</a>
<header class="page-heading"><div>@if(\Illuminate\Support\Facades\Route::has('metribay.workspaces'))<div class="eyebrow">{{ $workspace->name }}</div>@endif<h1>{{ __('Add project') }}<span class="heading-dot">.</span></h1><p class="page-description">{{ __('A project is one website, app or product.') }}</p></div></header>
<ol class="setup-progress" aria-label="{{ __('Setup progress') }}"><li aria-current="step">{{ __('Website') }}</li><li>{{ __('Competitor') }}</li><li>{{ __('First import') }}</li></ol>
<div class="form-width setup-body">
    <form class="form-stack" method="POST" action="{{ route('metribay.projects.start', $workspace->slug) }}">@csrf
        <div class="field"><label for="website">{{ __('Website address') }}</label><input id="website" name="website" value="{{ old('website') }}" maxlength="500" placeholder="example.com" inputmode="url" autocapitalize="none" autocorrect="off" spellcheck="false" autocomplete="url" aria-describedby="website-hint" required @if(!$byName) autofocus @endif>
        <p class="field-hint" id="website-hint">{{ $pageSpeed ? __('No other account needed. Metribay starts with page speed and the pages in your sitemap. You can connect analytics, search and more after that.') : __('No other account needed. Metribay starts with the pages in your sitemap. You can connect analytics, search and more after that.') }}</p></div>
        <div class="form-actions"><a class="button button-secondary" href="{{ route('metribay.dashboard', $workspace->slug) }}">{{ __('Cancel') }}</a><button class="button button-primary" type="submit">{{ __('Start with this website') }} →</button></div>
    </form>
    <details class="advanced-fields" @if($byName) open @endif><summary>{{ __('No website, or want to choose the data sources yourself?') }}</summary>
        <form class="form-stack" method="POST" action="{{ route('metribay.projects.store', $workspace->slug) }}">@csrf
            <div class="form-grid"><div class="field"><label for="new-project-name">{{ __('Project name') }}</label><input id="new-project-name" name="name" value="{{ old('name') }}" maxlength="120" placeholder="{{ __('My project') }}" required @if($byName) autofocus @endif></div><div class="field"><label for="new-project-domain">{{ __('Domain') }} <span class="optional">{{ __('optional') }}</span></label><input id="new-project-domain" name="domain" value="{{ old('domain') }}" placeholder="example.com" maxlength="253"></div></div>
            <div><button class="button button-secondary" type="submit">{{ __('Create project') }} →</button></div>
        </form>
    </details>
</div>
@endsection
