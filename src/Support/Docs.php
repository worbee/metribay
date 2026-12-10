<?php

namespace Metribay\Core\Support;

use Illuminate\Support\Str;

/** Links into the user documentation on the Metribay site, in the interface language when the site has it. */
final class Docs
{
    /** The documentation address; without a page, the documentation index. */
    public static function url(?string $page = null, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $prefix = $locale !== 'en' && array_key_exists($locale, (array) config('metribay.locales', [])) ? '/'.$locale : '';
        $page = $page === null ? '' : trim($page, '/').'/';

        return rtrim((string) config('metribay.marketing_url', 'https://metribay.com'), '/').$prefix.'/docs/'.$page;
    }

    /** The docs slug mapped to a route name (patterns allowed) in metribay.docs_pages; the first matching entry wins. */
    public static function pageFor(?string $routeName): ?string
    {
        if ($routeName === null || $routeName === '') {
            return null;
        }
        foreach ((array) config('metribay.docs_pages', []) as $pattern => $page) {
            if (Str::is((string) $pattern, $routeName)) {
                return is_string($page) && $page !== '' ? $page : null;
            }
        }

        return null;
    }

    /** The docs address for the page being shown, or null when the current route has no docs page. */
    public static function currentUrl(?string $locale = null): ?string
    {
        $page = self::pageFor(request()->route()?->getName());

        return $page === null ? null : self::url($page, $locale);
    }
}
