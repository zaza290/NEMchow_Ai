<?php

namespace App\Providers;

use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Replace Laravel's heavyweight debug exception page with a lightweight
        // one. The stock renderer takes ~17s on a cold error on Windows
        // (class-map realpath + ~95 vendor Blade compiles), which exceeds PHP's
        // 30s max_execution_time and turns every error into
        // "Maximum execution time exceeded". See App\Exceptions\FlatExceptionRenderer.
        $this->app->bind(
            \Illuminate\Contracts\Foundation\ExceptionRenderer::class,
            \App\Exceptions\FlatExceptionRenderer::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);
        if (env('APP_ENV') !== 'local') {
            URL::forceScheme('https');
        }
    }
}
