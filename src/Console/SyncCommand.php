<?php

namespace Metribay\Core\Console;

use Illuminate\Console\Command;
use Metribay\Core\Jobs\CollectSource;
use Metribay\Core\Models\Source;
use Metribay\Core\Models\Workspace;
use Metribay\Core\Services\WorkspaceContext;

class SyncCommand extends Command
{
    protected $signature = 'metribay:sync {--workspace=} {--kind=} {--except=} {--source=} {--inline} {--full}';

    protected $description = 'Dispatch workspace-scoped provider collection jobs';

    public function handle(WorkspaceContext $context): int
    {
        if (! config('metribay.collection.enabled', true)) {
            $this->info('Collection is switched off for this installation (METRIBAY_COLLECTION_ENABLED=false).');

            return self::SUCCESS;
        }
        $count = 0;
        $failed = 0;
        foreach (Workspace::query()->when($this->option('workspace'), fn ($q) => $q->where('slug', $this->option('workspace')))->cursor() as $workspace) {
            $context->run($workspace, function () use ($workspace, &$count, &$failed): void {
                foreach (Source::query()->where('enabled', true)->whereHas('project', fn ($q) => $q->where('archived', false))->when($this->option('kind'), fn ($q) => $q->where('kind', $this->option('kind')))->when($this->option('except'), fn ($q) => $q->whereNot('kind', $this->option('except')))->when($this->option('source'), fn ($q) => $q->whereKey($this->option('source')))->orderBy('id')->get() as $source) {
                    if ($source->kind === 'pagespeed' && ! $this->option('source') && ! $this->option('full') && $source->last_success_at?->gt(now()->subDay())) {
                        continue;
                    }
                    $job = new CollectSource($workspace->id, $source->id, (bool) $this->option('full'));
                    if ($this->option('inline')) {
                        try {
                            dispatch_sync($job);
                        } catch (\Throwable) {
                            $failed++;
                        }
                    } else {
                        dispatch($job->delay($this->offset($workspace->id, $source->id)));
                    } $count++;
                }
            });
        }
        $this->info("Collection: {$count} source jobs, {$failed} inline failures.");

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /**
     * A fixed per-source offset within the spread window: each source keeps its four-hour rhythm, while sources that
     * share a connection or provider start minutes apart rather than in one burst at the top of the hour. A one-off
     * sync of a single source starts at once.
     */
    private function offset(int $workspaceId, int $sourceId): int
    {
        $window = max(0, min(120, (int) config('metribay.collection.spread_minutes', 15))) * 60;
        if ($window === 0 || $this->option('source')) {
            return 0;
        }

        return crc32('metribay-collection:'.$workspaceId.':'.$sourceId) % $window;
    }
}
