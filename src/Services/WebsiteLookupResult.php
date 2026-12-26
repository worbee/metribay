<?php

declare(strict_types=1);

namespace Metribay\Core\Services;

final readonly class WebsiteLookupResult
{
    /**
     * @param  string  $url  The page as typed, on the host the site answers on.
     * @param  string  $domain  The host without "www.".
     * @param  bool  $tooLarge  There is a sitemap, but it lists more than Metribay follows.
     */
    public function __construct(
        public string $url,
        public string $domain,
        public ?string $sitemap,
        public bool $tooLarge = false,
    ) {}
}
