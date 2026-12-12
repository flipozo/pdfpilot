<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class EnsureGuestCookie
{
    public const COOKIE_NAME = 'pdftools_guest';

    public function handle(Request $request, Closure $next): Response
    {
        $cookieValue = $request->cookie(self::COOKIE_NAME);
        $needsCookie = ! is_string($cookieValue) || ! Str::isUuid($cookieValue);

        if ($needsCookie) {
            $cookieValue = (string) Str::uuid();
        }

        $guestHash = self::hashCookie($cookieValue);
        $request->attributes->set('guest_hash', $guestHash);

        /** @var Response $response */
        $response = $next($request);

        if ($needsCookie) {
            $response->headers->setCookie(
                Cookie::make(
                    self::COOKIE_NAME,
                    $cookieValue,
                    60 * 24 * 30,
                    '/',
                    null,
                    $request->isSecure(),
                    true,
                    false,
                    'lax',
                )
            );
        }

        return $response;
    }

    public static function hashCookie(string $cookieValue): string
    {
        return hash('sha256', $cookieValue.(string) config('app.key'));
    }
}
