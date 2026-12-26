{{-- The newest pages competitors added to their sitemaps (CompetitorPages), for everyone who can open the project. --}}
<section class="metric query-block competitor-pages span-6" id="competitor-pages" aria-labelledby="competitor-pages-heading" wire:key="competitor-pages">
    <div class="query-head"><h3 id="competitor-pages-heading">{{ __('Newest competitor pages') }}</h3></div>
    @if($competitorPages)
    <ul class="competitor-page-list">@foreach($competitorPages as $page)<li><a class="text-link" href="{{ $page['url'] }}" target="_blank" rel="noopener noreferrer nofollow">{{ $page['title'] }}</a><span class="muted">@if($multiple){{ $page['competitor'] }} · @endif<time datetime="{{ $page['date'] }}">{{ \Carbon\CarbonImmutable::parse($page['date'])->translatedFormat('j M Y') }}</time></span></li>@endforeach</ul>
    @else
    <p class="muted">{{ __('No new pages yet. Pages they add to their sitemap from now on appear here.') }}</p>
    @endif
</section>
