<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectToInstaller
{
    /**
     * Redirect all web requests to /install until storage/installed exists.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (is_file(storage_path('installed'))) {
            return $next($request);
        }

        if (app()->runningUnitTests() && ! config('app.installer_test', false)) {
            return $next($request);
        }

        if ($request->is('install', 'install/*', 'up')) {
            return $next($request);
        }

        return redirect()->route('install.index');
    }
}
