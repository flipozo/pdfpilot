<?php

namespace App\Http\Middleware;

use App\Services\QuotaService;
use App\Services\ToolAvailability;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureToolAccess
{
    public function __construct(
        private ToolAvailability $availability,
        private QuotaService $quota,
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $slug = (string) $request->route('slug');
        $tool = config('pdftools.tools', [])[$slug] ?? null;
        abort_unless(is_array($tool), 404);

        $tool = array_replace($tool, $this->availability->applyOverrides($slug, $tool));
        abort_unless($tool['enabled'], 404);

        $request->attributes->set('tool_config', $tool);
        if ($request->isMethodSafe()) {
            return $next($request);
        }

        $access = $this->quota->checkTier($tool['tier'], $request->user());
        if (! $access['allowed']) {
            if ($request->wantsJson() && ! $request->header('X-Inertia')) {
                return response()->json([
                    'message' => $access['message'],
                    'reason' => $access['reason'],
                ], $access['status']);
            }

            return redirect()->route('tools.show', ['slug' => $slug], 303)
                ->with('quota_reason', $access['reason']);
        }

        return $next($request);
    }
}
