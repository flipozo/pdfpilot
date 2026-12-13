<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Models\Setting;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);

        Fortify::loginView(fn () => Inertia::render('Auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => session('status'),
            'oneClickLoginEnabled' => (bool) config('auth.one_click_login'),
            'socialProviders' => $this->enabledSocialProviders(),
        ]));

        Fortify::registerView(fn () => Inertia::render('Auth/Register', [
            'socialProviders' => $this->enabledSocialProviders(),
        ]));

        Fortify::requestPasswordResetLinkView(fn () => Inertia::render('Auth/ForgotPassword', [
            'status' => session('status'),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('Auth/ResetPassword', [
            'email' => $request->input('email'),
            'token' => $request->route('token'),
        ]));

        Fortify::verifyEmailView(fn () => Inertia::render('Auth/VerifyEmail', [
            'status' => session('status'),
        ]));

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by(app(LoginRateLimiter::class)->throttleKeyFor($request));
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('passkeys', function (Request $request) {
            $credentialId = $request->input('credential.id');

            return Limit::perMinute(10)->by(
                ($credentialId ?: $request->session()->getId()).'|'.$request->ip()
            );
        });
    }

    /**
     * @return array{google: bool, github: bool}
     */
    protected function enabledSocialProviders(): array
    {
        $signin = array_merge(Setting::defaults()['signin_settings'], (array) Setting::getValue('signin_settings', []));

        return [
            'google' => (bool) ($signin['google_enabled'] ?? true)
                && filled(config('services.google.client_id'))
                && filled(config('services.google.client_secret')),
            'github' => (bool) ($signin['github_enabled'] ?? true)
                && filled(config('services.github.client_id'))
                && filled(config('services.github.client_secret')),
            'facebook' => (bool) ($signin['facebook_enabled'] ?? true)
                && filled(config('services.facebook.client_id'))
                && filled(config('services.facebook.client_secret')),
            'apple' => (bool) ($signin['apple_enabled'] ?? true)
                && filled(config('services.apple.client_id'))
                && filled(config('services.apple.client_secret')),
        ];
    }
}
