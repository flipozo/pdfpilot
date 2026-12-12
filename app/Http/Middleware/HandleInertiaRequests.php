<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use App\Services\PlanResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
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

        $defaults = Setting::defaults();
        $adSettings = array_merge($defaults['ad_settings'], (array) Setting::getValue('ad_settings', []));
        $hideAds = ! empty($adSettings['enabled']) && ! empty($adSettings['hide_ads_for_pro']) && $plan === 'pro';
        $adSlots = (! empty($adSettings['enabled']) && ! $hideAds)
            ? array_values(array_filter(
                (array) Setting::getValue('ad_slots', $defaults['ad_slots']),
                fn ($slot): bool => is_array($slot) && ! empty($slot['enabled']) && filled($slot['code'] ?? ''),
            ))
            : [];

        $languages = array_values(array_filter(
            (array) Setting::getValue('languages', $defaults['languages']),
            fn ($lang): bool => is_array($lang) && ! empty($lang['enabled']),
        ));
        $locale = App::getLocale();
        $activeLang = collect($languages)->firstWhere('code', $locale) ?? ($languages[0] ?? ['code' => 'en', 'rtl' => false]);
        $enPath = lang_path('en.json');
        $localePath = lang_path("{$locale}.json");
        $enStrings = is_file($enPath) ? (array) json_decode((string) file_get_contents($enPath), true) : [];
        $localeStrings = ($locale !== 'en' && is_file($localePath))
            ? (array) json_decode((string) file_get_contents($localePath), true)
            : [];
        $translations = array_merge($enStrings, $localeStrings);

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
                'announcement_bar' => array_merge($defaults['announcement_bar'], (array) Setting::getValue('announcement_bar', [])),
                'footer_settings' => array_merge($defaults['footer_settings'], (array) Setting::getValue('footer_settings', [])),
                'ads' => [
                    'enabled' => ! empty($adSettings['enabled']) && ! $hideAds,
                    'slots' => $adSlots,
                ],
                'localization' => [
                    'locale' => $locale,
                    'rtl' => ! empty($activeLang['rtl']),
                    'languages' => $languages,
                    'translations' => $translations,
                ],
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'quota_reason' => fn () => $request->session()->get('quota_reason'),
            ],
        ];
    }
}
