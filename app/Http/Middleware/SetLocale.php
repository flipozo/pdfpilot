<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $languages = Setting::getValue('languages', Setting::defaults()['languages']);
        $enabledCodes = [];
        $defaultCode = 'en';

        if (is_array($languages)) {
            foreach ($languages as $lang) {
                if (! is_array($lang) || empty($lang['enabled'])) {
                    continue;
                }
                $code = (string) ($lang['code'] ?? '');
                if ($code !== '') {
                    $enabledCodes[] = $code;
                    if (! empty($lang['is_default'])) {
                        $defaultCode = $code;
                    }
                }
            }
        }

        $sessionLocale = $request->hasSession() ? (string) $request->session()->get('locale', '') : '';
        $locale = ($sessionLocale !== '' && in_array($sessionLocale, $enabledCodes, true))
            ? $sessionLocale
            : $defaultCode;

        App::setLocale($locale);

        return $next($request);
    }
}
