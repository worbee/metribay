<?php

declare(strict_types=1);

namespace Metribay\Core\Services;

use Carbon\CarbonImmutable;
use Metribay\Core\Metrics\ProjectLayout;

/** One host-run data source of a project; the host supplies translated text. */
final readonly class ManagedSource
{
    public const STATUSES = ['healthy', 'delayed', 'failed', 'pending', 'disabled'];

    /**
     * @param  string  $status  One of STATUSES, with the same meaning as a data source's status.
     * @param  ?string  $detail  Why the status is not healthy, when there is something to say.
     * @param  ?string  $group  Project chart group that shows its results (ProjectLayout key), if any. ProjectLayout::HOST_GROUP
     *                          ("search" before Core 2.9) opens the host's own view there.
     * @param  string  $anchor  Element ID on the project page where its results or status appear.
     * @param  bool  $active  False when its owner turned it off: it then leaves the project index and its section leaves the
     *                        project page. Project settings and the project page's source count still list it. A "disabled"
     *                        source that is active is paused for another reason and stays in view.
     */
    public function __construct(
        public string $key,
        public string $label,
        public string $provider,
        public string $status,
        public ?CarbonImmutable $lastSuccess = null,
        public ?string $detail = null,
        public ?string $group = null,
        public string $anchor = '',
        public ?string $manageUrl = null,
        public ?string $manageLabel = null,
        public bool $active = true,
    ) {
        if (! in_array($status, self::STATUSES, true)) {
            throw new \InvalidArgumentException('Unknown managed source status.');
        }
    }

    /** Whether the host's view has something to show for this source on the project page. */
    public function fillsHostGroup(): bool
    {
        return $this->active && in_array($this->group, [ProjectLayout::HOST_GROUP, 'search'], true);
    }
}
