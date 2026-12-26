<?php

declare(strict_types=1);

namespace Metribay\Core\Connectors;

/** The property is missing from the account's Search Console list, or Google lists the account as unverified. Safe to display. */
final class SearchConsoleUnverified extends ConnectorException
{
    public const MESSAGE = 'Google doesn’t list the connected account as a verified user of this Search Console property. Verify the property again in Search Console, or choose an account that has access. Collection then resumes by itself.';

    public function __construct()
    {
        parent::__construct(self::MESSAGE);
    }
}
