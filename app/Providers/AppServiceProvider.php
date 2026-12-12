<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if (! is_file(storage_path('installed')) && ! $this->app->runningUnitTests()) {
            if (empty(config('app.key'))) {
                config(['app.key' => 'base64:'.base64_encode(hash('sha256', base_path(), true))]);
            }

            if (! $this->app->runningInConsole()) {
                config([
                    'session.driver' => 'file',
                    'cache.default' => 'file',
                ]);
            }
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
