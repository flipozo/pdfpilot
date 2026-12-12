<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use App\Services\PlanResolver;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $planResolver = app(PlanResolver::class);
        $plan = $planResolver->resolve($user);

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                    'is_admin' => $user->isAdmin(),
                    'plan' => $plan,
                    'plan_label' => $planResolver->limits($plan)['label'],
                ] : null,
            ],
            'plan' => $plan,
            'planLimits' => $planResolver->limits($plan),
            'siteSettings' => [
                'appearance' => array_merge(Setting::defaults()['appearance'], (array) Setting::getValue('appearance', [])),
                'cookie_consent' => array_merge(Setting::defaults()['cookie_consent'], (array) Setting::getValue('cookie_consent', [])),
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'quota_reason' => fn () => $request->session()->get('quota_reason'),
            ],
        ];
    }
}
