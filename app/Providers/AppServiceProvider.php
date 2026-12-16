<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;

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
        Event::listen(Login::class, function (Login $event): void {
            if ($event->user->is_active) {
                $event->user->forceFill(['last_login_at' => now()])->save();
            }
        });

        Vite::prefetch(concurrency: 3);
        // Supabase Storage S3-compatible filesystem driver.
        // ACL parameters are removed because Supabase Storage does not support S3 ACLs.
        $this->app['filesystem']->extend('supabase-s3', function ($app, array $config) {
            foreach (['key', 'secret', 'region', 'bucket', 'endpoint'] as $required) {
                if (
                    ! isset($config[$required]) ||
                    trim((string) $config[$required]) === ''
                ) {
                    throw new \InvalidArgumentException(
                        "Supabase S3 disk configuration is missing [{$required}]."
                    );
                }
            }

            $client = new \Aws\S3\S3Client([
                'version' => 'latest',
                'region' => $config['region'],
                'endpoint' => $config['endpoint'],
                'credentials' => [
                    'key' => $config['key'],
                    'secret' => $config['secret'],
                ],
                'use_path_style_endpoint' => $config['use_path_style_endpoint'] ?? true,
            ]);

            $client->getHandlerList()->appendInit(
                \Aws\Middleware::mapCommand(
                    static function (\Aws\CommandInterface $command) {
                        unset($command['ACL']);

                        return $command;
                    }
                ),
                'supabase-remove-unsupported-acl'
            );

            $root = (string) ($config['root'] ?? '');
            $visibility = (string) ($config['visibility'] ?? 'public');

            $adapter = new \App\Filesystem\SupabaseS3Adapter(
                $client,
                (string) $config['bucket'],
                $visibility,
                $root,
                null,
                null,
                $config['options'] ?? [],
                (bool) ($config['stream_reads'] ?? false),
            );

            if ($config['read-only'] ?? false) {
                $adapter = new \League\Flysystem\ReadOnly\ReadOnlyFilesystemAdapter($adapter);
            }

            if (! empty($config['prefix'])) {
                $adapter = new \League\Flysystem\PathPrefixing\PathPrefixedAdapter(
                    $adapter,
                    $config['prefix']
                );
            }

            $config['retain_visibility'] = false;

            $flysystem = new \League\Flysystem\Filesystem(
                $adapter,
                \Illuminate\Support\Arr::only($config, [
                    'directory_visibility',
                    'disable_asserts',
                    'retain_visibility',
                    'temporary_url',
                    'url',
                    'visibility',
                ])
            );

            return new \Illuminate\Filesystem\AwsS3V3Adapter(
                $flysystem,
                $adapter,
                $config,
                $client
            );
        });

        RateLimiter::for('face-login', function (Request $request) {
            return Limit::perMinute(5)->by('face-login|'.$request->ip());
        });

        if (env('APP_ENV') !== 'local') {
            URL::forceScheme('https');
        }
    }
}
