<?php

declare(strict_types=1);

namespace Metribay\Core\Services;

use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Metribay\Core\Connectors\ConnectorException;
use Metribay\Core\Connectors\ContentUrl;
use Metribay\Core\Connectors\PageSpeedUrl;
use Metribay\Core\Connectors\ProviderRequestLimit;
use Metribay\Core\Connectors\SafeHttpClient;
use Metribay\Core\Connectors\SitemapConnector;
use Metribay\Core\Connectors\SitemapTooLarge;

/**
 * Turns "example.com" into what Metribay can follow without an account: the address the site answers on, and its
 * sitemap from robots.txt or a usual place. Everything goes through SafeHttpClient, within one time budget, because
 * a person is waiting for the answer.
 */
class WebsiteLookup
{
    /** Seconds for the whole lookup, and for one request. */
    private const BUDGET = 20.0;

    private const TIMEOUT = 8;

    private const MAX_REDIRECTS = 3;

    /** Sitemaps named in robots.txt that are tried, in their order. */
    private const MAX_ROBOTS = 3;

    private const USUAL_PATHS = ['/sitemap.xml', '/sitemap_index.xml', '/wp-sitemap.xml'];

    public function __construct(private readonly SafeHttpClient $http) {}

    /**
     * A typed website address as a public HTTPS URL. The scheme is optional and http becomes https.
     *
     * @throws ConnectorException
     */
    public static function normalize(string $address): string
    {
        $address = trim($address);
        $address = preg_match('~^https?://~i', $address) === 1 ? (string) preg_replace('~^https?://~i', 'https://', $address) : 'https://'.$address;
        $address = (string) preg_replace('/#.*$/s', '', $address);
        if (preg_match('~^https://([^/?]+)(.*)$~s', $address, $parts) === 1 && preg_match('/[^\x00-\x7F]/', $parts[1]) === 1) {
            $ascii = idn_to_ascii($parts[1], IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
            $address = 'https://'.($ascii === false ? '' : $ascii).$parts[2];
        }

        return PageSpeedUrl::normalize($address);
    }

    /** The domain a website is known by, without "www.". */
    public static function domain(string $url): string
    {
        return (string) preg_replace('/^www\./', '', (string) parse_url($url, PHP_URL_HOST));
    }

    /**
     * @throws ConnectorException The site does not answer over HTTPS.
     * @throws ProviderRequestLimit
     */
    public function find(string $url): WebsiteLookupResult
    {
        $deadline = microtime(true) + self::BUDGET;
        $url = $this->canonical($url, $deadline);
        $tooLarge = false;
        $sitemap = null;
        try {
            $tried = [];
            foreach ($this->candidates(PageSpeedUrl::origin($url), $deadline) as $candidate) {
                if (isset($tried[$candidate]) || $this->timeout($deadline) === 0) {
                    continue;
                }
                $tried[$candidate] = true;
                try {
                    (new SitemapConnector($this->http))->inspect($candidate, fn (): int => $this->timeout($deadline));
                    $sitemap = $candidate;
                    break;
                } catch (SitemapTooLarge) {
                    $tooLarge = true;
                } catch (ConnectorException) {
                    // Not a sitemap Metribay can read; the next place may have one.
                }
            }
        } catch (ProviderRequestLimit) {
            // The site or the host asks for fewer requests: go on without a sitemap.
        }

        return new WebsiteLookupResult($url, self::domain($url), $sitemap, $sitemap === null && $tooLarge);
    }

    /** The address the site answers on: many sites answer only with or only without "www.". */
    private function canonical(string $url, float $deadline): string
    {
        try {
            return $this->follow($url, $deadline);
        } catch (ConnectorException $exception) {
            $host = (string) parse_url($url, PHP_URL_HOST);
            if (str_starts_with($host, 'www.')) {
                throw $exception;
            }

            return $this->follow((string) preg_replace('~^https://~', 'https://www.', $url), $deadline);
        }
    }

    private function follow(string $url, float $deadline): string
    {
        $current = $url;
        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            $timeout = $this->timeout($deadline);
            if ($timeout === 0) {
                break;
            }
            $response = $this->http->request('GET', $current, ['headers' => ['Accept' => 'text/html,*/*;q=0.8']], $timeout, returnRedirect: true);
            if (! $response->redirect() || $response->header('Location') === '') {
                break;
            }
            try {
                $next = PageSpeedUrl::normalize((string) preg_replace('/#.*$/s', '', (string) UriResolver::resolve(new Uri($current), new Uri($response->header('Location')))));
            } catch (\Throwable) {
                break;
            }
            $current = $next;
        }
        // Only "www." may change. A redirect to a language folder, a sign-in or another domain keeps the typed address.
        if (self::domain($current) !== self::domain($url)) {
            return $url;
        }

        return (string) preg_replace('~^https://[^/]+~', PageSpeedUrl::origin($current), $url);
    }

    /** @return iterable<int, string> Lazily, so robots.txt decides before the usual places are asked. */
    private function candidates(string $origin, float $deadline): iterable
    {
        foreach ($this->robots($origin, $deadline) as $url) {
            yield $url;
        }
        foreach (self::USUAL_PATHS as $path) {
            yield $origin.$path;
        }
    }

    /** @return list<string> */
    private function robots(string $origin, float $deadline): array
    {
        $timeout = $this->timeout($deadline);
        if ($timeout === 0) {
            return [];
        }
        try {
            $response = $this->http->request('GET', $origin.'/robots.txt', ['headers' => ['Accept' => 'text/plain,*/*;q=0.8']], $timeout, returnRedirect: true);
        } catch (ConnectorException) {
            return [];
        }
        if ($response->status() !== 200 || ! preg_match_all('/^[ \t]*sitemap[ \t]*:[ \t]*(\S+)/mi', $response->body(), $matches)) {
            return [];
        }
        $urls = [];
        foreach ($matches[1] as $value) {
            try {
                $url = (string) UriResolver::resolve(new Uri($origin.'/'), new Uri($value));
                $urls[] = ContentUrl::normalize((string) preg_replace('~^http://~i', 'https://', $url));
            } catch (\Throwable) {
                continue;
            }
        }

        return array_slice(array_values(array_unique($urls)), 0, self::MAX_ROBOTS);
    }

    /** Seconds the next request may take; 0 when the budget is used up. */
    private function timeout(float $deadline): int
    {
        $left = (int) floor($deadline - microtime(true));

        return $left < 1 ? 0 : min(self::TIMEOUT, $left);
    }
}
