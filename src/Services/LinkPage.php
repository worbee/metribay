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
        if (! $response->ok() || strlen($response->body()) > 128_000) {
            return null;
        }
        $rules = [];
        foreach (preg_split('/\R/', $response->body()) ?: [] as $line) {
            if (preg_match('/^\s*disallow\s*:\s*([^#]+)/i', $line, $match) && trim($match[1]) !== '') {
                $rules[] = trim($match[1]);
            }
        }

        return $rules;
    }

    /** @param list<string> $rules */
    public static function allowed(string $url, array $rules): bool
    {
        $path = (string) (parse_url($url, PHP_URL_PATH) ?: '/');
        foreach ($rules as $rule) {
            $end = str_ends_with($rule, '$');
            $pattern = str_replace('\\*', '.*', preg_quote($end ? substr($rule, 0, -1) : $rule, '~'));
            if (preg_match('~^'.$pattern.($end ? '$' : '').'~', $path)) {
                return false;
            }
        }

        return true;
    }

    /** @return array{language: string, paragraphs: list<string>, links: list<string>}|null */
    public function read(string $url): ?array
    {
        $response = $this->http->request('GET', $url, ['headers' => ['Accept' => 'text/html']], 5);
        if (! $response->ok() || ! str_contains(strtolower($response->header('Content-Type')), 'text/html') || str_contains(strtolower($response->header('X-Robots-Tag')), 'noindex')) {
            return null;
        }

        return self::parse($url, $response->body());
    }

    /** @return array{language: string, paragraphs: list<string>, links: list<string>}|null */
    public static function parse(string $url, string $html): ?array
    {
        $dom = new DOMDocument;
        if ($html === '' || strlen($html) > 2_000_000 || ! @$dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            return null;
        }
        $xpath = new DOMXPath($dom);
        foreach ($xpath->query('//meta[translate(@name,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="robots" or translate(@name,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="googlebot"]') ?: [] as $meta) {
            if ($meta instanceof DOMElement && str_contains(strtolower($meta->getAttribute('content')), 'noindex')) {
                return null;
            }
        }
        foreach ($xpath->query('//link[translate(@rel,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="canonical"]') ?: [] as $canonical) {
            if ($canonical instanceof DOMElement && self::resolve($url, $canonical->getAttribute('href')) !== $url) {
                return null;
            }
        }
        $body = $xpath->query('//article')->item(0) ?? $xpath->query('//main')->item(0);
        if (! $body instanceof DOMElement) {
            return null;
        }
        foreach ($xpath->query('.//nav|.//header|.//footer|.//aside|.//script|.//style|.//form|.//template|.//*[@hidden or @aria-hidden="true"]', $body) ?: [] as $node) {
            $node->parentNode?->removeChild($node);
        }
        $links = [];
        foreach ($xpath->query('.//a[@href]', $body) ?: [] as $link) {
            if ($link instanceof DOMElement && ($href = self::resolve($url, $link->getAttribute('href'))) !== null) {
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

        return ['language' => strtolower(explode('-', $language)[0]), 'paragraphs' => $paragraphs, 'links' => array_values(array_unique($links))];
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
