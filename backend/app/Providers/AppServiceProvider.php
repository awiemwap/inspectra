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
        $this->app->scoped(\App\Support\Ui\TranslationMonitor::class);
        $this->app->scoped(\App\Services\Api\ApiContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('inspectra-localization.monitor', false)) {
            app('translator')->handleMissingKeysUsing(static function ($key, $replace, $locale, $fallback) {
                app(\App\Support\Ui\TranslationMonitor::class)->record('missing', (string) $key, (string) $locale);
                return $key;
            });
        }
    }
}
