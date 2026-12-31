<?php

namespace Metribay\Core\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Metribay\Core\Models\ImprovementScan;
use Metribay\Core\Models\Project;
use Metribay\Core\Models\Workspace;
use Metribay\Core\Services\ImprovementSuggestions;
use Metribay\Core\Services\WorkspaceContext;
use Throwable;

final class ScanImprovements implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 600;

    public function __construct(public int $workspaceId, public int $projectId, public string $generation) {}

    public function handle(WorkspaceContext $context, ImprovementSuggestions $suggestions): void
    {
        $workspace = Workspace::query()->find($this->workspaceId);
        if (! $workspace) {
            return;
        }
        $context->run($workspace, function () use ($suggestions): void {
            $project = Project::query()->find($this->projectId);
            $scan = $project ? $suggestions->current($project) : null;
            if (! $project || ! $scan || $scan->generation !== $this->generation || $scan->status !== 'queued') {
                return;
            }
            $claimed = ImprovementScan::query()->whereKey($scan->id)->where('generation', $this->generation)->where('status', 'queued')->update(['status' => 'running']);
            if (! $claimed) {
                return;
            }
            $result = $suggestions->scan($project, $scan);
            DB::transaction(function () use ($result, $scan): void {
                $current = ImprovementScan::query()->whereKey($scan->id)->where('generation', $this->generation)->lockForUpdate()->first();
                if (! $current) {
                    return;
                }
                if ($result === null) {
                    $current->update(['status' => 'failed']);

                    return;
                }
                // Preserve a dismissal made while the worker was outside the transaction.
                $dismissed = array_column(array_filter($current->results, fn (array $r): bool => $r['status'] === 'dismissed'), 'key');
                $result['results'] = array_map(function (array $r) use ($dismissed): array {
                    if (in_array($r['key'], $dismissed, true)) {
                        $r['status'] = 'dismissed';
                    }

                    return $r;
                }, $result['results']);
                $current->update($result + ['status' => 'complete', 'completed_at' => now()]);
            });
        });
    }

    public function failed(?Throwable $exception): void
    {
        $workspace = Workspace::query()->find($this->workspaceId);
        if ($workspace) {
            app(WorkspaceContext::class)->run($workspace, fn () => ImprovementScan::query()->where('project_id', $this->projectId)->where('generation', $this->generation)->update(['status' => 'failed']));
        }
    }
}
