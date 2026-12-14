<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use App\Services\PlanResolver;
use App\Services\ToolAvailability;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /**
     * Only the published layout belongs in the public page payload.
     *
     * @return list<array<string, mixed>>
     */
    private function publishedLayout(string $key): array
    {
        $first = null;
        foreach ((array) Setting::getValue($key, []) as $layout) {
            if (! is_array($layout['devices']['desktop'] ?? null) || ! is_array($layout['devices']['mobile'] ?? null)) {
                continue;
            }
            if (! empty($layout['isDefault'])) {
                return [$layout];
            }
            $first ??= $layout;
        }

        return $first === null ? [] : [$first];
    }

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

        $defaults = Setting::defaults();
        $adSettings = array_merge($defaults['ad_settings'], (array) Setting::getValue('ad_settings', []));
        $hideAds = ! empty($adSettings['enabled']) && ! empty($adSettings['hide_ads_for_pro']) && $plan === 'pro';
        $adSlots = (! empty($adSettings['enabled']) && ! $hideAds)
            ? array_values(array_filter(
                (array) Setting::getValue('ad_slots', $defaults['ad_slots']),
                fn ($slot): bool => is_array($slot) && ! empty($slot['enabled']) && filled($slot['code'] ?? ''),
            ))
            : [];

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
                'appearance' => array_merge($defaults['appearance'], (array) Setting::getValue('appearance', [])),
                'cookie_consent' => array_merge($defaults['cookie_consent'], (array) Setting::getValue('cookie_consent', [])),
                'navigationTools' => fn (): array => array_map(
                    fn (array $tool): array => array_intersect_key($tool, array_flip(['slug', 'name', 'category', 'tier', 'enabled'])),
                    app(ToolAvailability::class)->catalog(),
                ),
                'toolCategories' => config('pdftools.categories', []),
                'plans' => config('pdftools.plans', []),
                'footer_settings' => array_merge($defaults['footer_settings'], (array) Setting::getValue('footer_settings', [])),
                'header_layouts' => $this->publishedLayout('header_layouts'),
                'footer_layouts' => $this->publishedLayout('footer_layouts'),
                'ads' => [
                    'enabled' => ! empty($adSettings['enabled']) && ! $hideAds,
                    'slots' => $adSlots,
                ],
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'upgrade_tool' => fn () => $request->session()->get('upgrade_tool'),
                'quota_reason' => fn () => $request->session()->get('quota_reason'),
            ],
        ];
    }
}
