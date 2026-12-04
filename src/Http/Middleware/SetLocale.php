<?php

namespace Metribay\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Metribay\Core\Services\Locales;

/** Uses the signed-in user's language, then the guest's choice, then the browser's preference. */
class SetLocale
{
    public const ATTRIBUTE = 'metribay.locale';

    public function handle(Request $request, Closure $next): mixed
    {
        // A guest arriving with ?lang= (such as from the marketing site) chooses that language for the session.
        $requested = $request->query('lang');
        // The demo's visitors share one account, so their language stays in the session.
        if ((! $request->user() || DemoMode::enabled()) && $request->hasSession() && Locales::supported($requested)) {
            $request->session()->put(Locales::SESSION_KEY, $requested);
        }
        $locale = Locales::forRequest($request);
        $request->attributes->set(self::ATTRIBUTE, $locale);
        app()->setLocale($locale);

        return $next($request);
    }
}
