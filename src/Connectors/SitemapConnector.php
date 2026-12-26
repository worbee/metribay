<?php

declare(strict_types=1);

namespace Metribay\Core\Connectors;

use Carbon\CarbonImmutable;
use DOMDocument;
use DOMElement;
use Metribay\Core\Services\ProviderCatalog;

/**
 * Published URLs from one sitemap. A sitemap index is read through to its urlsets.
 * The current URL count is a snapshot. The store tracks first-seen URLs independently
 * of optional events; lastmod is modification metadata, never a publication date.
 */
final class SitemapConnector extends ContentConnector
{
    public const MAX_URLS = 2000;

    public const MAX_DOCUMENTS = 50;

    private const NAMESPACE = 'http://www.sitemaps.org/schemas/sitemap/0.9';

    private const NESTED_INDEX_ERROR = 'A sitemap index must list sitemap files, not another index.';

    private const DOCUMENT_LIMIT_ERROR = 'This sitemap index lists more sitemaps than Metribay can read. No partial totals were accepted.';

    private const URL_LIMIT_ERROR = 'This sitemap has more URLs than Metribay can store. No partial totals were accepted.';

    public function collect(SourceConfiguration $source, array $credentials, CarbonImmutable $now): CollectionResult
    {
        $this->utcOnly($source, 'Sitemap');
        $url = ContentUrl::normalize($source->config['url'] ?? null);
        $configuration = new SourceConfiguration($source->kind, $source->config, $source->reportingTimezone);
        [, $today] = $this->window($configuration, $now, 1, 180);
        $now = $now->utc();
        $seen = [];
        $root = $this->fetch($url, $seen);
        $name = $root->documentElement?->localName;
        if ($name === 'sitemapindex') {
            $children = $this->entries($root, 'sitemap', self::MAX_DOCUMENTS - 1);
            $urls = [];
            foreach ($children as $child) {
                $document = $this->fetch($child['loc'], $seen);
                if ($document->documentElement?->localName !== 'urlset') {
                    throw new ConnectorException(self::NESTED_INDEX_ERROR);
                }
                $urls = [...$urls, ...$this->entries($document, 'url', self::MAX_URLS - count($urls))];
            }
        } elseif ($name === 'urlset') {
            $urls = $this->entries($root, 'url', self::MAX_URLS);
        } else {
            throw new ConnectorException('This URL did not return a sitemap or a sitemap index.');
        }
        /*
         * A URL can be listed more than once, most often in two files of one index (WordPress SEO plugins list the
         * blog page with both pages and posts). It is one published URL; its latest lastmod is kept.
         */
        $modified = [];
        foreach ($urls as $entry) {
            $loc = $entry['loc'];
            $occurred = null;
            if ($entry['lastmod'] !== null) {
                $occurred = $this->moment($entry['lastmod']);
                if ($occurred > $now) {
                    throw new ConnectorException('The sitemap returned a future lastmod date.');
                }
            }
            $previous = $modified[$loc] ?? null;
            $modified[$loc] = $previous === null || ($occurred !== null && $occurred > $previous) ? $occurred : $previous;
        }
        $catalog = [];
        $events = [];
        foreach ($modified as $loc => $occurred) {
            $loc = (string) $loc;
            $occurred = $occurred?->toIso8601String();
            $catalog[] = ['url' => $loc, 'last_modified_at' => $occurred];
            $events[] = [
                'origin' => 'sitemap_url',
                'external_id' => hash('sha256', $loc),
                'title' => $this->title($loc),
                'body' => '',
                'url' => $loc,
                'occurred_at' => $occurred,
            ];
        }
        // A competitor's pages keep metrics of their own, so they never count as the project's.
        $metric = ProviderCatalog::competitor($source->kind, $source->config) ? 'competitor_urls' : 'published_urls';
        $daily = [$this->daily($metric, $today->toDateString(), (float) count($catalog))];

        // The sitemap is the current catalog, so URLs that disappeared are removed at any age.
        return new CollectionResult(daily: $daily, events: $events, authoritativeEvents: ['sitemap_url' => null],
            replaceDailyDates: [$today->toDateString() => [$metric]], sitemapUrls: $catalog);
    }

    /** Reads only the first document; the import reads the sitemaps an index lists. */
    public function checkAddress(string $url): void
    {
        // One request: a second answer of 0 seconds stops before the first child.
        $requests = 0;
        $this->inspect($url, function () use (&$requests): int {
            return $requests++ === 0 ? self::TIMEOUT : 0;
        });
    }

    /**
     * Reads as much of a sitemap as the time allows, to refuse one that is too large before it becomes a data source.
     *
     * @param  callable(): int  $timeout  Seconds the next request may take; 0 stops reading.
     *
     * @throws SitemapTooLarge
     */
    public function inspect(string $url, callable $timeout): void
    {
        $seen = [];
        $root = $this->fetch($url, $seen, max(1, $timeout()));
        $name = $root->documentElement?->localName;
        if ($name === 'urlset') {
            $this->entries($root, 'url', self::MAX_URLS);

            return;
        }
        if ($name !== 'sitemapindex') {
            throw new ConnectorException('This URL did not return a sitemap or a sitemap index.');
        }
        $count = 0;
        foreach ($this->entries($root, 'sitemap', self::MAX_DOCUMENTS - 1) as $child) {
            $seconds = $timeout();
            if ($seconds < 1) {
                return;
            }
            try {
                $document = $this->fetch($child['loc'], $seen, $seconds);
            } catch (ConnectorException|ProviderRequestLimit) {
                // The index is readable. The import reports a child that stays unreadable.
                return;
            }
            if ($document->documentElement?->localName !== 'urlset') {
                throw new ConnectorException(self::NESTED_INDEX_ERROR);
            }
            $count += count($this->entries($document, 'url', self::MAX_URLS - $count));
        }
    }

    /**
     * @param  array<string, true>  $seen
     */
    private function fetch(string $url, array &$seen, int $timeout = self::TIMEOUT): DOMDocument
    {
        $url = ContentUrl::normalize($url);
        if (isset($seen[$url])) {
            throw new ConnectorException('The sitemap pointed at a document that was already read.');
        }
        [$body, $final] = $this->document($url, 'The sitemap', $timeout);
        if (isset($seen[$final])) {
            throw new ConnectorException('The sitemap pointed at a document that was already read.');
        }
        $seen[$url] = true;
        $seen[$final] = true;
        $previous = libxml_use_internal_errors(true);
        $document = new DOMDocument;
        $loaded = $document->loadXML($body, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if ($loaded !== true || $document->doctype !== null || ! $document->documentElement instanceof DOMElement) {
            throw new ConnectorException('The sitemap is not valid XML.');
        }
        $namespace = $document->documentElement->namespaceURI;
        if (! in_array($namespace, [null, '', self::NAMESPACE], true)) {
            throw new ConnectorException('The sitemap uses an unsupported namespace.');
        }

        return $document;
    }

    /**
     * @return list<array{loc: string, lastmod: string|null}>
     */
    private function entries(DOMDocument $document, string $wrapper, int $remaining): array
    {
        $root = $document->documentElement;
        $namespace = $root?->namespaceURI;
        $nodes = ($namespace === self::NAMESPACE)
            ? $document->getElementsByTagNameNS(self::NAMESPACE, $wrapper)
            : $document->getElementsByTagName($wrapper);
        $entries = [];
        foreach ($nodes as $node) {
            if ($node->parentNode !== $root) {
                continue;
            }
            if (count($entries) >= $remaining) {
                throw new SitemapTooLarge($wrapper === 'sitemap' ? self::DOCUMENT_LIMIT_ERROR : self::URL_LIMIT_ERROR);
            }
            $loc = null;
            $lastmod = null;
            foreach ($node->childNodes as $child) {
                if (! $child instanceof DOMElement) {
                    continue;
                }
                if ($namespace === self::NAMESPACE && $child->namespaceURI !== self::NAMESPACE) {
                    continue;
                }
                if ($child->localName === 'loc' && $loc === null) {
                    $loc = trim($child->textContent);
                } elseif ($child->localName === 'lastmod' && $lastmod === null && trim($child->textContent) !== '') {
                    $lastmod = trim($child->textContent);
                }
            }
            if ($loc === null || $loc === '') {
                throw new ConnectorException('A sitemap entry has no address.');
            }
            $entries[] = ['loc' => $wrapper === 'sitemap' ? ContentUrl::normalize($loc) : ContentUrl::page($loc), 'lastmod' => $lastmod];
        }

        return $entries;
    }

    private function moment(string $value): CarbonImmutable
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) === 1) {
            return CarbonImmutable::parse($this->date($value, 'Sitemap').'T00:00:00Z');
        }
        if (preg_match('/^(\d{4}-\d{2}-\d{2}T\d{2}:\d{2})(Z|[+-]\d{2}:\d{2})$/D', $value, $parts) === 1) {
            $value = $parts[1].':00'.$parts[2];
        }

        return $this->timestamp($value, 'Sitemap');
    }

    private function title(string $url): string
    {
        $parts = parse_url($url);
        $path = $parts['path'] ?? '/';
        $title = ($path === '' || $path === '/') ? (string) ($parts['host'] ?? $url) : $path;
        if (isset($parts['query']) && $parts['query'] !== '') {
            $title .= '?'.$parts['query'];
        }
        $title = $this->plain($title, 200);

        return $title !== '' ? $title : $url;
    }
}
