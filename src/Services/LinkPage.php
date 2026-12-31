<?php

namespace Metribay\Core\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Metribay\Core\Connectors\SafeHttpClient;

/** Read only public HTML. No scripts, credentials, redirects or navigation traversal. */
final class LinkPage
{
    public function __construct(private readonly SafeHttpClient $http) {}

    public static function ownUrl(string $url, string $domain): bool
    {
        $parts = parse_url($url);

        return strlen($url) <= 2048 && ! preg_match('/[\x00-\x20\x7f\\\\]/', $url) && $parts !== false
            && ($parts['scheme'] ?? null) === 'https' && isset($parts['host']) && in_array(strtolower($parts['host']), [strtolower($domain), 'www.'.strtolower($domain)], true)
            && ($parts['port'] ?? 443) === 443 && ! isset($parts['query']) && ! isset($parts['fragment'])
            && ! isset($parts['user']) && ! isset($parts['pass']);
    }

    /**
     * Conservative robots handling: even a disallow for another agent is respected. Null means unavailable.
     *
     * @return list<string>|null
     */
    public function robots(string $url): ?array
    {
        $origin = 'https://'.parse_url($url, PHP_URL_HOST);
        $response = $this->http->request('GET', $origin.'/robots.txt', ['headers' => ['Accept' => 'text/plain']], 5, returnRedirect: true);
        if (in_array($response->status(), [404, 410], true)) {
            return [];
        }
        if (! $response->ok() || strlen($response->body()) > 128_000
            || str_contains(strtolower($response->header('Content-Type')), 'text/html') || str_starts_with(ltrim($response->body(), "\xEF\xBB\xBF \r\n\t"), '<')) {
            return null;
        }
        $rules = [];
        foreach (preg_split('/\R/', $response->body()) ?: [] as $line) {
            if (preg_match('/^\s*disallow\s*:\s*([^#]+)/i', $line, $match) && trim($match[1]) !== '') {
                $rule = trim($match[1]);
                if (count($rules) >= 1024 || strlen($rule) > 2048 || substr_count(rawurldecode($rule), '*') > 32) {
                    return null; // Unusually large or complex rules are not safe to sample.
                }
                $rules[] = $rule;
            }
        }

        return $rules;
    }

    /** @param list<string> $rules */
    public static function allowed(string $url, array $rules): bool
    {
        $path = (string) (parse_url($url, PHP_URL_PATH) ?: '/');
        // A server or HTTP client may decode an escaped path or normalize dot segments.
        // Check all of those forms. A conservative match is safer than crawling a disallowed URL.
        $decoded = rawurldecode($path);
        $paths = array_unique([$path, $decoded, UriResolver::removeDotSegments($path), UriResolver::removeDotSegments($decoded)]);
        foreach ($rules as $rule) {
            foreach (array_unique([$rule, rawurldecode($rule)]) as $variant) {
                $end = str_ends_with($variant, '$');
                $pattern = str_replace('\\*', '.*', preg_quote($end ? substr($variant, 0, -1) : $variant, '~'));
                foreach ($paths as $candidate) {
                    if (preg_match('~^'.$pattern.($end ? '$' : '').'~', $candidate) !== 0) {
                        return false;
                    }
                }
            }
        }

        return true;
    }

    /** @return array{language: string, heading: string, paragraphs: list<string>, links: list<string>}|null */
    public function read(string $url): ?array
    {
        $response = $this->http->request('GET', $url, ['headers' => ['Accept' => 'text/html']], 5);
        if (! $response->ok() || ! str_contains(strtolower($response->header('Content-Type')), 'text/html') || self::noIndex($response->header('X-Robots-Tag'))) {
            return null;
        }

        return self::parse($url, $response->body());
    }

    /** @return array{language: string, heading: string, paragraphs: list<string>, links: list<string>}|null */
    public static function parse(string $url, string $html): ?array
    {
        $dom = new DOMDocument;
        if ($html === '' || strlen($html) > 2_000_000 || ! @$dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            return null;
        }
        $xpath = new DOMXPath($dom);
        foreach ($xpath->query('//meta[translate(@name,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="robots" or translate(@name,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="googlebot"]') ?: [] as $meta) {
            if ($meta instanceof DOMElement && self::noIndex($meta->getAttribute('content'))) {
                return null;
            }
        }
        $base = $url;
        $baseElement = $xpath->query('//base[@href]')->item(0);
        if ($baseElement instanceof DOMElement && trim($baseElement->getAttribute('href')) !== '') {
            $resolved = self::resolve($url, $baseElement->getAttribute('href'));
            if ($resolved === null || strcasecmp((string) parse_url($resolved, PHP_URL_HOST), (string) parse_url($url, PHP_URL_HOST)) !== 0) {
                return null;
            }
            $base = $resolved;
        }
        foreach ($xpath->query('//link[contains(concat(" ",normalize-space(translate(@rel,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz"))," "), " canonical ")]') ?: [] as $canonical) {
            if ($canonical instanceof DOMElement && self::resolve($base, $canonical->getAttribute('href')) !== $url) {
                return null;
            }
        }
        $body = $xpath->query('//main')->item(0) ?? $xpath->query('//article')->item(0);
        if (! $body instanceof DOMElement) {
            return null;
        }
        $heading = trim((string) preg_replace('/\s+/u', ' ', $xpath->query('.//h1[not(ancestor-or-self::*[@hidden or @aria-hidden="true"])]', $body)->item(0)->textContent ?? ''));
        foreach ($xpath->query('.//nav|.//header|.//footer|.//aside|.//script|.//style|.//form|.//template|.//*[@hidden or @aria-hidden="true"]', $body) ?: [] as $node) {
            $node->parentNode?->removeChild($node);
        }
        $links = [];
        foreach ($xpath->query('.//a[@href]', $body) ?: [] as $link) {
            if ($link instanceof DOMElement && ($href = self::resolve($base, $link->getAttribute('href'))) !== null) {
                $links[] = $href;
            }
        }
        $paragraphs = [];
        foreach ($xpath->query('.//p[not(ancestor::a) and not(descendant::a)]', $body) ?: [] as $paragraph) {
            $text = trim((string) preg_replace('/\s+/u', ' ', $paragraph->textContent));
            if (count($paragraphs) < 400 && mb_strlen($text) <= 2000) {
                $paragraphs[] = $text;
            }
        }
        // Leave the introductory paragraph alone. Never invent or rewrite wording.
        array_shift($paragraphs);
        $language = $dom->documentElement?->getAttribute('lang') ?? '';

        return ['heading' => $heading, 'language' => strtolower(explode('-', $language)[0]), 'paragraphs' => $paragraphs, 'links' => array_values(array_unique($links))];
    }

    private static function noIndex(string $directives): bool
    {
        return str_contains(strtolower($directives), 'noindex') || preg_match('/(?:^|[\s,:;])none(?:$|[\s,;])/i', $directives) === 1;
    }

    private static function resolve(string $base, string $href): ?string
    {
        if (trim($href) === '') {
            return null;
        }
        try {
            $uri = UriResolver::resolve(new Uri($base), new Uri($href))->withFragment('');

            return $uri->getScheme() === 'https' && $uri->getUserInfo() === '' ? (string) $uri : null;
        } catch (\InvalidArgumentException) {
            return null;
        }
    }
}
