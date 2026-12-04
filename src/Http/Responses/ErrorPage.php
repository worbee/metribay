<?php

namespace Metribay\Core\Http\Responses;

use Carbon\CarbonImmutable;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Metribay\Core\Http\Middleware\RequestReference;
use Metribay\Core\Http\Middleware\SetLocale;
use Metribay\Core\Services\Locales;
use Symfony\Component\HttpFoundation\HeaderBag;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class ErrorPage
{
    public const ATTRIBUTE = 'metribay.error_page';

    /** @return array{errorPage: true, signedIn: bool, homeUrl: string, homeLabel: string, loginUrl: string, backUrl: string, retryUrl: string, switchUrl: ?string, retryWait: ?string, reference: ?string, reportUrl: ?string} */
    public function details(Request $request, ?HttpExceptionInterface $exception): array
    {
        $request->attributes->set(self::ATTRIBUTE, true);
        $status = $exception?->getStatusCode() ?? 500;
        $locale = $request->attributes->get(SetLocale::ATTRIBUTE)
            ?? ($request->hasSession() ? $request->session()->get(Locales::SESSION_KEY) : null)
            ?? $request->getPreferredLanguage(array_keys(Locales::all()));
        if (Locales::supported($locale)) {
            app()->setLocale($locale);
        }
        $signedIn = in_array($status, [403, 404], true)
            && rescue(fn (): bool => $this->signedIn($request), false, report: false);
        $locale = $request->query('lang');
        if (Locales::supported($locale)) {
            app()->setLocale($locale);
        }

        $homeUrl = route('metribay.home', absolute: false);
        $loginUrl = route('login', absolute: false);
        $previous = strtok($request->headers->get('Referer', ''), '?#');
        $backUrl = $previous !== false && str_starts_with($previous, $request->getSchemeAndHttpHost().'/')
            && strcspn($previous, "\r\n\\") === strlen($previous)
            && $previous !== $request->url() ? $previous : null;
        $reference = $request->attributes->get(RequestReference::KEY);
        $reference = $status >= 500 && is_string($reference) ? $reference : null;

        return [
            'errorPage' => true,
            'signedIn' => $signedIn,
            'homeUrl' => $homeUrl,
            'homeLabel' => __($signedIn ? 'Go to dashboard' : 'Sign in'),
            'loginUrl' => $loginUrl,
            'backUrl' => $backUrl ?? ($signedIn ? $homeUrl : $loginUrl),
            'retryUrl' => $request->isMethodSafe() ? '' : ($backUrl ?? $homeUrl),
            'switchUrl' => $signedIn && $request->route('workspace') !== null && Route::has('metribay.workspaces')
                ? route('metribay.workspaces', absolute: false) : null,
            'retryWait' => $status === 429 ? $this->retryWait($exception) : null,
            'reference' => $reference,
            'reportUrl' => $status !== 503 ? $this->reportUrl($request, $reference) : null,
        ];
    }

    private function signedIn(Request $request): bool
    {
        if ($request->hasSession()) {
            app()->setLocale(Locales::forRequest($request));

            return $request->user() !== null;
        }

        // A missing route never goes through the web group. Read an existing session without saving it.
        if (! $request->cookies->has((string) config('session.cookie'))) {
            return false;
        }

        $signedIn = false;
        app(EncryptCookies::class)->handle(clone $request, function (Request $request) use (&$signedIn): Response {
            $session = app(StartSession::class)->getSession($request);
            $id = $request->cookies->get($session->getName());
            if (is_string($id) && $session->isValidId($id)) {
                $session->start();
                $request->setLaravelSession($session);
                app()->setLocale(Locales::forRequest($request));
                $signedIn = $request->user() !== null;
            }

            return new Response;
        });

        return $signedIn;
    }

    private function retryWait(?HttpExceptionInterface $exception): ?string
    {
        $retryAfter = new HeaderBag($exception?->getHeaders() ?? [])->get('Retry-After');
        if ($retryAfter === null) {
            return null;
        }

        $now = CarbonImmutable::now('UTC');
        $seconds = ctype_digit($retryAfter) ? (int) $retryAfter : 0;
        if (! ctype_digit($retryAfter)) {
            $date = \DateTimeImmutable::createFromFormat(\DateTimeInterface::RFC7231, $retryAfter, new \DateTimeZone('UTC'));
            $seconds = $date ? $date->getTimestamp() - $now->getTimestamp() : 0;
        }

        return $seconds > 0 && $seconds <= 31_536_000
            ? $now->addSeconds($seconds)->locale(app()->getLocale())->diffForHumans($now, ['syntax' => CarbonImmutable::DIFF_ABSOLUTE, 'parts' => 2])
            : null;
    }

    private function reportUrl(Request $request, ?string $reference): ?string
    {
        $address = config('metribay.support_email');
        if ($reference === null || ! is_string($address) || ! filter_var($address, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        // Route patterns retain the path without putting tokens or other parameters in the email.
        $path = $request->route()?->uri();
        $details = [
            'subject' => 'Metribay error '.$reference,
            'body' => "Error reference: {$reference}\r\nUTC time: ".now('UTC')->toIso8601ZuluString()
                ."\r\nPath: ".($path === null ? '(unmatched)' : '/'.ltrim($path, '/')),
        ];

        return 'mailto:'.str_replace('%40', '@', rawurlencode($address)).'?'.http_build_query($details, encoding_type: PHP_QUERY_RFC3986);
    }
}
