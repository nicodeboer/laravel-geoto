<?php

namespace Geoto\Laravel;

use Geoto\Laravel\Http\Controllers\WebhookController;
use Geoto\Laravel\Http\Middleware\VerifyGeotoSignature;
use Illuminate\Cache\CacheManager;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Routing\Route as RouteInstance;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class GeotoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/geoto.php', 'geoto');

        $this->app->singleton(Geoto::class, function ($app) {
            $config = $app['config']->get('geoto', []);
            $cache = ($config['cache']['ttl'] ?? 0) > 0
                ? $app->make(CacheManager::class)->store($config['cache']['store'] ?? null)
                : null;

            return new Geoto($app->make(Http::class), $config, $cache);
        });

        $this->app->alias(Geoto::class, 'geoto');
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'geoto');

        $this->app->make(Router::class)->aliasMiddleware('geoto.webhook', VerifyGeotoSignature::class);

        /*
         * Route::geotoWebhooks('webhooks/geoto') registers a signed, CSRF-free
         * POST endpoint that dispatches AddressChangesReceived / WebhookPingReceived.
         */
        Route::macro('geotoWebhooks', function (string $uri = 'webhooks/geoto'): RouteInstance {
            return Route::post($uri, WebhookController::class)
                ->middleware('geoto.webhook')
                ->withoutMiddleware([VerifyCsrfToken::class, 'Illuminate\Foundation\Http\Middleware\ValidateCsrfToken'])
                ->name('geoto.webhooks');
        });

        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/../config/geoto.php' => config_path('geoto.php')], 'geoto-config');
            $this->publishes([__DIR__.'/../lang' => $this->app->langPath('vendor/geoto')], 'geoto-lang');
        }
    }
}
