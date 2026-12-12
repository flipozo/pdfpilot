<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HandleSeoRedirects
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('admin', 'admin/*', 'install', 'install/*') || ! $request->isMethod('GET')) {
            return $next($request);
        }

        $redirects = Setting::getValue('seo_redirects', []);
        if (! is_array($redirects) || $redirects === []) {
            return $next($request);
        }

        $path = '/'.ltrim($request->getPathInfo(), '/');

        foreach ($redirects as $rule) {
            if (! is_array($rule) || empty($rule['enabled'])) {
                continue;
            }

            $from = '/'.ltrim((string) ($rule['from_path'] ?? ''), '/');
            $to = (string) ($rule['to_url'] ?? '');
            $status = (int) ($rule['status_code'] ?? 301);

            if ($from !== '/' && $from === $path && $to !== '') {
                return redirect($to, in_array($status, [301, 302], true) ? $status : 301);
            }
        }

        return $next($request);
    }
}
