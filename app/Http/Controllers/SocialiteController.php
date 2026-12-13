<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

class SocialiteController extends Controller
{
    public function redirect(string $provider): SymfonyRedirectResponse|RedirectResponse
    {
        if (! $this->isConfigured($provider)) {
            return redirect()
                ->route('login')
                ->with('status', ucfirst($provider).' login is not configured yet.');
        }

        return Socialite::driver($provider)->redirect();
    }

    public function callback(Request $request, string $provider): RedirectResponse
    {
        if (! $this->isConfigured($provider)) {
            return redirect()
                ->route('login')
                ->with('status', ucfirst($provider).' login is not configured yet.');
        }

        try {
            $socialUser = Socialite::driver($provider)->user();
        } catch (Throwable) {
            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Unable to authenticate with '.ucfirst($provider).'. Please try again.']);
        }

        $email = $socialUser->getEmail();
        if (! is_string($email) || $email === '') {
            return redirect()
                ->route('login')
                ->withErrors(['email' => ucfirst($provider).' did not provide an email address.']);
        }

        $user = User::query()
            ->where(function ($query) use ($provider, $socialUser): void {
                $query->where('provider', $provider)
                    ->where('provider_id', (string) $socialUser->getId());
            })
            ->orWhere('email', $email)
            ->first();

        if ($user === null) {
            $user = User::query()->create([
                'name' => $socialUser->getName() ?: $socialUser->getNickname() ?: 'User',
                'email' => $email,
                'provider' => $provider,
                'provider_id' => (string) $socialUser->getId(),
                'avatar' => $socialUser->getAvatar(),
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();

            Role::findOrCreate('user', 'web');
            $user->assignRole('user');
        } else {
            $user->forceFill([
                'provider' => $user->provider ?? $provider,
                'provider_id' => $user->provider_id ?? (string) $socialUser->getId(),
                'avatar' => $socialUser->getAvatar() ?? $user->avatar,
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    protected function isConfigured(string $provider): bool
    {
        $signin = array_merge(Setting::defaults()['signin_settings'], (array) Setting::getValue('signin_settings', []));

        return (bool) ($signin["{$provider}_enabled"] ?? true)
            && filled(config("services.{$provider}.client_id"))
            && filled(config("services.{$provider}.client_secret"));
    }
}
