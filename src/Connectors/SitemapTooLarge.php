<?php

declare(strict_types=1);

namespace Metribay\Core\Connectors;

/** A readable sitemap that lists more pages or files than Metribay follows. Safe to display. */
final class SitemapTooLarge extends ConnectorException
{
    public const MESSAGE = 'This sitemap is too large. Metribay follows up to 2,000 pages in 49 files. Use the address of a smaller sitemap instead.';
}
