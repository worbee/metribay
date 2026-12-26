<?php

namespace Metribay\Core\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Metribay\Core\Connectors\ConnectorException;
use Metribay\Core\Connectors\ConnectorRegistry;
use Metribay\Core\Connectors\ProviderRequestLimit;
use Metribay\Core\Connectors\SourceConfiguration;
use Metribay\Core\Contracts\ConnectionCredentials;
use Metribay\Core\Contracts\PageSpeedCredentials;
use Metribay\Core\Models\Connection;
use Metribay\Core\Models\DailyMetric;
use Metribay\Core\Models\SearchQueryMonth;
use Metribay\Core\Models\Source;
use Metribay\Core\Models\SyncRun;

class Collector
{
    public function __construct(private ConnectorRegistry $connectors, private MetricStore $store) {}

    public function run(Source $source, bool $full = false): SyncRun
    {
        $source = Source::query()->findOrFail($source->id);
        $now = CarbonImmutable::now('UTC');
        $version = $source->version;
        $connection = $source->connection;
        $connectionVersion = $connection?->version;
        $run = SyncRun::create(['source_id' => $source->id, 'started_at' => $now, 'status' => 'running']);
        $source->forceFill(['last_started_at' => $now])->save();
        try {
            $credentials = $connection ? app(ConnectionCredentials::class)->resolve($connection) : ($source->kind === 'pagespeed' ? app(PageSpeedCredentials::class)->resolve() : []);
            $from = null;
            // Recheck recent revisions while keeping exact current/previous visitor period queries.
            // Git history is always recomputed across the configured window (force pushes/late merges).
            if (! $full && $source->last_success_at && ! in_array($source->kind, ['github', 'github_releases', 'feed', 'sitemap', 'azure_devops', 'uptimerobot', 'pagespeed', 'bluesky', 'mastodon'], true)) {
                $today = $now->setTimezone($source->reporting_timezone)->startOfDay();
                if ($source->kind === 'paddle') {
                    $today = $today->subDay();
                }
                $days = $source->config[$source->kind === 'wporg' ? 'limit' : 'days'] ?? 180;
                $overlap = (int) config('metribay.collection.revision_overlap_days', 7);
                $from = $source->last_success_at->setTimezone($source->reporting_timezone)->startOfDay()->subDays($overlap)->max($today->subDays($days - 1));
            }
            $archived = in_array($source->kind, ProviderCatalog::QUERY_PROVIDERS, true)
                ? SearchQueryMonth::query()->where('source_id', $source->id)->pluck('month')->map(fn (CarbonImmutable $month): string => $month->format('Y-m'))->all() : [];
            $lists = $full || $this->listsDue($source, $now);
            // Search Console's AI figures came later than its other metrics: a source without them reads its whole window once.
            $stored = $source->kind === 'gsc' && DailyMetric::query()->where('source_id', $source->id)->where('metric', 'ai_impressions')->exists() ? ['ai_impressions'] : [];
            [$periodMonths, $breakdownMonths] = app(ReportMonths::class)->toRead($source, $now, $lists);
            $result = ProviderCatalog::withoutConvertedEvents($source->kind, $source->config ?? [], $this->connectors->for($source->kind)->collect(new SourceConfiguration($source->kind, $source->config ?? [], $source->reporting_timezone, $from, $archived, $lists, $periodMonths, $breakdownMonths, $stored), $credentials, $now));
            if ($result->breakdownErrors !== []) {
                // Breakdowns are optional: the metrics are saved and the stored breakdowns of these dimensions stay.
                Log::warning('Metribay could not update audience breakdowns.', ['source_id' => $source->id, 'kind' => $source->kind, 'errors' => $result->breakdownErrors]);
            }
            $finished = CarbonImmutable::now('UTC');
            DB::transaction(function () use ($source, $result, $now, $finished, $version, $connection, $connectionVersion, $run): void {
                $fresh = Source::query()->lockForUpdate()->findOrFail($source->id);
                $changedConnection = $connection && Connection::query()->whereKey($connection->id)->lockForUpdate()->value('version') !== $connectionVersion;
                if ($fresh->version !== $version || ! $fresh->enabled || $fresh->project->archived || $changedConnection) {
                    $run->update(['status' => 'cancelled', 'finished_at' => $finished]);

                    return;
                }
                $rows = $this->store->persist($fresh, $result, $now);
                $fresh->forceFill(['last_success_at' => $finished, 'consecutive_failures' => 0, 'error_code' => null, 'error_detail' => null])->save();
                // A successful run keeps why an optional list or metric could not be read.
                $run->update(['status' => 'success', 'rows_written' => $rows, 'error_detail' => self::skippedDetail($result->breakdownErrors), 'finished_at' => $finished]);
            });
        } catch (\Throwable $error) {
            if (! Source::query()->whereKey($source->id)->exists()) {
                // Deleted while its import ran, and its runs with it: there is nothing left to record or retry.
                return $run->forceFill(['status' => 'cancelled']);
            }
            $code = class_basename($error);
            $detail = self::errorDetail($error);
            DB::transaction(function () use ($source, $run, $code, $detail): void {
                $finished = CarbonImmutable::now('UTC');
                Source::query()->whereKey($source->id)->update(['last_error_at' => $finished, 'consecutive_failures' => DB::raw('consecutive_failures + 1'), 'error_code' => $code, 'error_detail' => $detail]);
                $run->update(['status' => 'failed', 'error_code' => $code, 'error_detail' => $detail, 'finished_at' => $finished]);
            });
        }

        return $run->fresh();
    }

    /**
     * Connector and request-limit messages are bounded and credential-free by contract, so they are kept for operators.
     * Any other exception may carry provider bodies, SQL or paths: only its class name (error_code) is stored.
     */
    public static function errorDetail(\Throwable $error): ?string
    {
        if (! $error instanceof ConnectorException && ! $error instanceof ProviderRequestLimit) {
            return null;
        }

        return self::bounded($error->getMessage());
    }

    /** @param  array<string, string>  $errors  Safe connector messages by the list or metric that was skipped. */
    private static function skippedDetail(array $errors): ?string
    {
        return self::bounded(implode(' ', array_map(fn (string $part, string $message): string => $part.': '.$message, array_keys($errors), $errors)));
    }

    private static function bounded(string $message): ?string
    {
        $message = trim((string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $message));

        return $message === '' ? null : mb_strimwidth($message, 0, 255, '…');
    }

    /**
     * Audience and search top lists cover 7 to 90 days and refresh about once a day, which keeps a provider's request budget for the
     * metrics (Plausible allows 600 requests an hour per key). Each source has its own slot among the day's four-hourly
     * syncs, so sources sharing a key spread out. A source without lists, or with lists older than a day, reads them now.
     */
    private function listsDue(Source $source, CarbonImmutable $now): bool
    {
        if (! ProviderCatalog::hasBreakdowns($source->kind, $source->config ?? []) && ProviderCatalog::searchDimensions($source->kind) === []) {
            return false;
        }
        if ($source->breakdowns_collected_at === null) {
            return true;
        }
        $age = $source->breakdowns_collected_at->diffInHours($now);

        return $age >= 26 || ($age >= 20 && intdiv($now->hour, 4) === $source->id % 6);
    }
}
