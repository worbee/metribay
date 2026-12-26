@extends('metribay::layouts/app')
@section('title', __('Follow a competitor'))
@section('content')
@php($projectUrl = route('metribay.projects.show', ['workspace'=>$workspace->slug,'project'=>$project->id]))
<a class="breadcrumb" href="{{ $projectUrl }}">@include('metribay::partials/icon',['name'=>'arrow-left']) {{ $project->name }}</a>
<header class="page-heading"><div><div class="eyebrow">{{ $project->name }}</div><h1>{{ __('Follow a competitor') }}<span class="heading-dot">.</span></h1><p class="page-description">{{ __('See when they publish new pages, and which ones. Metribay reads their public sitemap, so it needs no account.') }}</p></div></header>
@if($started)
<ol class="setup-progress" aria-label="{{ __('Setup progress') }}"><li>{{ __('Website') }}</li><li aria-current="step">{{ __('Competitor') }}</li><li>{{ __('First import') }}</li></ol>
@endif
<div class="form-width setup-body">
    @if($started)
    <ul class="start-summary" aria-label="{{ __('Added to :project', ['project' => $project->name]) }}">
        @if($pageSpeed)<li>@include('metribay::partials/icon',['name'=>'check'])<span><strong>{{ __('Page speed') }}</strong> · {{ __('Tested daily on mobile. If Google has enough visitor data for the site, up to 40 weeks of history come with it.') }}</span></li>@endif
        @if($sitemap)<li>@include('metribay::partials/icon',['name'=>'check'])<span><strong>Sitemap</strong> · {{ __('Pages you publish from now on are counted.') }} <span class="resource-identifier">{{ $sitemap->config['url'] }}</span></span></li>
        @else<li>@include('metribay::partials/icon',['name'=>'info'])<span><strong>Sitemap</strong> · {{ __('Metribay found no sitemap it can follow. If you have one, add its address under Add data source.') }}</span></li>@endif
    </ul>
    @endif
    @if($competitors)<p class="muted">{{ __('Already following: :domains', ['domains' => implode(', ', $competitors)]) }}</p>@endif
    <form class="form-stack" method="POST" action="{{ route('metribay.projects.competitor.store', ['workspace'=>$workspace->slug,'project'=>$project->id]) }}">@csrf
        <div class="field"><label for="website">{{ __('Competitor’s website') }}</label><input id="website" name="website" value="{{ old('website') }}" maxlength="500" placeholder="competitor.com" inputmode="url" autocapitalize="none" autocorrect="off" spellcheck="false" autocomplete="off" aria-describedby="website-hint" required autofocus>
        <p class="field-hint" id="website-hint">{{ __('Their pages stay apart from your own numbers. The first import sets the starting point; pages they add after that are counted.') }}</p></div>
        <div class="form-actions"><a class="button button-secondary" href="{{ $projectUrl }}">{{ $started ? __('Skip for now') : __('Cancel') }}</a><button class="button button-primary" type="submit">{{ __('Follow this competitor') }} →</button></div>
    </form>
</div>
@endsection
