<?php

namespace Metribay\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Metribay\Core\Http\Responses\ErrorPage;
use Symfony\Component\HttpFoundation\Response;

class RequestReference
{
    public const HEADER = 'X-Request-Id';

    public const KEY = 'request_id';

    public function handle(Request $request, Closure $next): Response
    {
        $reference = (string) Str::ulid();
        $request->attributes->set(self::KEY, $reference);
        Context::add([self::KEY => $reference] + $this->requestContext($request));

        $response = $next($request);
        $response->headers->set(self::HEADER, $reference);
        if ($request->attributes->getBoolean(ErrorPage::ATTRIBUTE)) {
            $response->headers->set('Cache-Control', 'no-store, private');
            $response->headers->set('Referrer-Policy', 'same-origin');
        }

        return $response;
    }

    /** @return array<string, string|null> */
    protected function requestContext(Request $request): array
    {
        return [];
    }
}
