<?php

declare(strict_types=1);

namespace Metribay\Core\Connectors;

/**
 * A provider refused a request because its rate limit or quota is used up (HTTP 429, or Google's quota status).
 * The message is fixed and credential-free. Collection stops sending further requests to that provider in the same
 * run; the next scheduled sync retries and stored data is kept.
 */
final class RequestLimited extends ConnectorException
{
    public function __construct(string $provider)
    {
        parent::__construct("{$provider} is limiting requests for this account or property. Scheduled imports will retry; your existing data is safe.");
    }
}
