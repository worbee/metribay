<?php

declare(strict_types=1);

namespace Metribay\Core\Jobs;

use Illuminate\Support\Facades\Log;

/**
 * A collection attempt failed and the queue will retry it. Reported as a warning: the source's error detail and the
 * failed sync run hold the cause, and the final failed attempt is still reported as an error.
 */
final class CollectionAttemptFailed extends \RuntimeException
{
    public const MESSAGE = 'Collection attempt failed; it will be retried.';

    public const REQUEST_LIMITED = 'Collection stopped at a provider request limit; the next scheduled sync retries.';

    public function __construct()
    {
        parent::__construct(self::MESSAGE);
    }

    public function report(): void
    {
        Log::warning(self::MESSAGE, ['exception' => $this]);
    }
}
