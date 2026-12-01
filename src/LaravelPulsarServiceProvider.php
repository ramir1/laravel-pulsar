<?php

declare(strict_types=1);

namespace Ramir1\LaravelPulsar;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Ramir1\LaravelPulsar\Http\Controllers\StatusController;
use Ramir1\LaravelPulsar\Http\Middleware\VerifyPulsarToken;

class LaravelPulsarServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/pulsar.php', 'pulsar');

        $this->app->singleton(Pulsar::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/pulsar.php' => config_path('pulsar.php'),
            ], 'pulsar-config');
        }

        $this->registerRoute();
    }

    private function registerRoute(): void
    {
        if (! config('pulsar.enabled', true) || ! config('pulsar.route.enabled', true) || $this->app->routesAreCached()) {
            return;
        }

        Route::get((string) config('pulsar.route.path', 'pulsar/v0.1/status'), StatusController::class)
            ->middleware([...(array) config('pulsar.route.middleware', []), VerifyPulsarToken::class])
            ->name('pulsar.status');
    }
}
