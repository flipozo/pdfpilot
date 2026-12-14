<?php

namespace App\Http\Middleware;

use App\Services\QuotaService;
use App\Services\ToolAvailability;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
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

        $access = $this->quota->checkTier($tool['tier'], $request->user());
        if (! $access['allowed']) {
            if ($request->isMethodSafe()) {
                return Inertia::render('Tools/Locked', [
                    'tool' => [
                        'slug' => $slug,
                        'name' => $tool['name'],
                        'description' => $tool['description'],
                        'tier' => $tool['tier'],
                    ],
                ])->toResponse($request);
            }

            if ($request->wantsJson() && ! $request->header('X-Inertia')) {
                return response()->json([
                    'message' => $access['message'],
                    'reason' => $access['reason'],
                ], $access['status']);
            }

            return redirect()->route('tools.show', ['slug' => $slug], 303);
        }

        $request->attributes->set('tool_config', $tool);

        return $next($request);
    }
}
