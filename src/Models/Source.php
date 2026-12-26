<?php

namespace Metribay\Core\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Metribay\Core\Connectors\GscConnector;
use Metribay\Core\Models\Concerns\BelongsToWorkspace;
use Metribay\Core\Services\ProviderCatalog;

class Source extends Model
{
    use BelongsToWorkspace;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['version' => 'integer', 'config' => 'array', 'enabled' => 'boolean', 'last_success_at' => 'immutable_datetime', 'last_error_at' => 'immutable_datetime', 'last_started_at' => 'immutable_datetime', 'sitemap_baselined_at' => 'immutable_datetime', 'breakdowns_collected_at' => 'immutable_datetime'];
    }

    /** True while there is no history to lose: no import succeeded and no metric is stored, for example from a history file. */
    public function neverImported(): bool
    {
        return $this->last_success_at === null
            && ! DB::table('daily_metrics')->where('source_id', $this->id)->exists()
            && ! DB::table('period_metrics')->where('source_id', $this->id)->exists();
    }

    /** A competitor's sitemap: its pages are never the project's own. */
    public function followsCompetitor(): bool
    {
        return ProviderCatalog::competitor($this->kind, $this->config ?? []);
    }

    /** A Search Console property of a YouTube, Instagram, TikTok or X profile rather than a website. */
    public function isSocialProfile(): bool
    {
        return $this->kind === 'gsc' && GscConnector::isPlatform($this->config['site_url'] ?? null);
    }

    /**
     * Search Console sources of websites, without those of social profiles.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function searchSites(Builder $query): void
    {
        $query->where('kind', 'gsc')->where(fn (Builder $q) => $q->whereNull('config->site_url')->orWhere('config->site_url', 'not like', GscConnector::PLATFORM_PREFIX.'%'));
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** @return BelongsTo<Connection, $this> */
    public function connection(): BelongsTo
    {
        return $this->belongsTo(Connection::class);
    }
}
