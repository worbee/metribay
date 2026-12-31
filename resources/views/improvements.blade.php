@extends('metribay::layouts/app')
@section('title', __('Suggestions'))
@section('content')
@php
    $params = ['workspace' => $workspace->slug, 'project' => $project->id];
    $results = collect($scan?->results ?? []);
    $open = $results->where('status', 'open')->values();
    $verified = $results->where('status', 'verified')->values();
    $number = fn ($value) => $value === null ? '—' : \Illuminate\Support\Number::format($value, maxPrecision: 1, locale: app()->getLocale());
@endphp
<a class="breadcrumb" href="{{ route('metribay.projects.show', $params) }}">@include('metribay::partials/icon',['name'=>'arrow-left']) {{ $project->name }}</a>
<header class="page-heading"><div><h1>{{ __('Suggestions') }}</h1><p class="page-description">{{ __('Find useful next steps from your project’s data.') }}</p></div></header>
<section class="project-findings" aria-labelledby="search-opportunities">
    <h2 id="search-opportunities">{{ __('Search opportunities') }}</h2>
    <p class="muted">{{ __('Review queries ranking close to the top of search results. Start with the ones that fit your business.') }}</p>
    @forelse($reports as $report)
        <h3>{{ $report['source']['label'] }}</h3>
        <p class="query-caption">{{ $report['start_date'] }} – {{ $report['end_date'] }} @if($report['partial']) · {{ __('Partial') }} @endif</p>
        @if($report['opportunities'])
        <div class="table-scroll query-scroll"><table class="query-table"><thead><tr><th scope="col">{{ __('Query') }}</th><th scope="col" class="number">{{ __('Clicks') }}</th><th scope="col" class="number">{{ __('Impressions') }}</th><th scope="col" class="number">{{ __('Position') }}</th></tr></thead><tbody>
            @foreach(array_slice($report['opportunities'], 0, 10) as $row)
            <tr><th scope="row" class="query-text">{{ $row['query'] }}</th><td class="number">{{ $number($row['clicks']) }}</td><td class="number">{{ $number($row['impressions']) }}</td><td class="number">{{ $number($row['position']) }}</td></tr>
            @endforeach
        </tbody></table></div>
        @else<p>{{ __('No opportunities in this period.') }}</p>@endif
    @empty<p>{{ __('No data') }}</p>@endforelse
    <p><a class="text-link" href="{{ route('metribay.projects.show', $params + ['view' => 'search']) }}">{{ __('Top queries') }} →</a></p>
</section>
<section class="project-findings" aria-labelledby="link-opportunities">
    <h2 id="link-opportunities">{{ __('Internal link opportunities') }}</h2>
    <p class="muted">{{ __('Find phrases already on your pages that could link to a page ranking in Google. Nothing on your website is changed.') }}</p>
    @if(!$eligible)<p>{{ __('Connect Search Console and import your sitemap first. You can scan once a day.') }}</p>@endif
    @if($mayEdit && $eligible && (!$scan || $scan->requested_at->lte(now()->subDay())))
        <form method="POST" action="{{ route('metribay.projects.improvements.scan', $params) }}">@csrf<button class="button button-primary" type="submit">{{ $scan ? __('Scan again') : __('Scan for links') }}</button></form>
    @endif
    @if($scan && in_array($scan->status, ['queued', 'running'], true))<p role="status">{{ __('Scan queued. Refresh this page in a few minutes.') }}</p>@elseif($scan?->status === 'failed')<p role="status">{{ __('Scan could not finish. Previous results, if any, are kept.') }}</p>@endif
    @if($scan?->completed_at)
        <p class="query-caption">{{ __('Last scan: :date. Read :checked of :total sitemap pages.', ['date' => $scan->completed_at->translatedFormat('j M Y H:i').' UTC', 'checked' => $scan->pages_checked, 'total' => $scan->pages_total]) }}</p>
        <p class="muted">{{ __('This is a sample, not a full-site audit. Review every link before adding it. Rankings can change for many reasons.') }}</p>
        @if($open->isEmpty() && $verified->isEmpty())<p>{{ $scan->pages_checked ? __('No links found in the pages checked.') : __('No suitable target queries found.') }}</p>@endif
        @foreach($open->concat($verified) as $result)
        <article class="finding">
            <h3>{{ $result['status'] === 'verified' ? __('Link verified') : __('Add a contextual link') }} · {{ $result['query'] }}</h3>
            @if($result['checked_generation'] !== $scan->generation || $scan->status !== 'complete')<p class="muted">{{ __('Not checked in the latest scan.') }}</p>@endif
            <p><strong>{{ __('Source page') }}:</strong> <a class="text-link resource-identifier" href="{{ $result['source'] }}" rel="noopener noreferrer" target="_blank">{{ $result['source'] }}</a></p>
            <p><strong>{{ __('Target page') }}:</strong> <a class="text-link resource-identifier" href="{{ $result['target'] }}" rel="noopener noreferrer" target="_blank">{{ $result['target'] }}</a></p>
            @if(isset($result['context']) && $result['status'] === 'open')
                <p class="finding-detail"><strong>{{ __('Nearby text') }}</strong> · {{ $result['context'] }}</p>
                <p class="finding-detail"><strong>{{ __('Suggested sentence') }}</strong> · {{ __('See also “:title”.', ['title' => $result['anchor']], $result['language']) }}</p>
            @endif
            <p class="finding-title"><strong>{{ __('Anchor text') }}:</strong> {{ $result['anchor'] }}</p>
            <div class="table-scroll query-scroll"><table class="query-table"><thead><tr><th scope="col">{{ __('Period') }}</th><th scope="col" class="number">{{ __('Clicks') }}</th><th scope="col" class="number">{{ __('Impressions') }}</th><th scope="col" class="number">{{ __('Position') }}</th></tr></thead><tbody>
            <tr><th scope="row">{{ $result['baseline']['start'] }} – {{ $result['baseline']['end'] }}</th><td class="number">{{ $number($result['baseline']['clicks']) }}</td><td class="number">{{ $number($result['baseline']['impressions']) }}</td><td class="number">{{ $number($result['baseline']['position']) }}</td></tr>
            @if($result['latest']['end'] !== $result['baseline']['end'])<tr><th scope="row">{{ $result['latest']['start'] }} – {{ $result['latest']['end'] }}</th><td class="number">{{ $number($result['latest']['clicks']) }}</td><td class="number">{{ $number($result['latest']['impressions']) }}</td><td class="number">{{ $number($result['latest']['position']) }}</td></tr>@endif
            </tbody></table></div>
            @if($result['status'] === 'verified')<p class="muted">{{ __('Link verified') }} · {{ $result['verified_at'] }}</p>@elseif($mayEdit)<form method="POST" action="{{ route('metribay.projects.improvements.dismiss', $params) }}">@csrf<input type="hidden" name="key" value="{{ $result['key'] }}"><button class="button button-secondary button-small" type="submit">{{ __('Not now') }}</button></form>@endif
        </article>
        @endforeach
    @endif
</section>
@endsection
