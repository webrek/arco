<?php

namespace Webrek\Arco\Laravel;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Webrek\Arco\ArcoService;
use Webrek\Arco\Clock\SystemClock;
use Webrek\Arco\ConsentService;
use Webrek\Arco\Contracts\ArcoRequestRepository;
use Webrek\Arco\Contracts\Clock;
use Webrek\Arco\Contracts\ConsentRepository;
use Webrek\Arco\Contracts\EventDispatcher;
use Webrek\Arco\Laravel\Console\PendingRequestsCommand;

class ArcoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../../config/arco.php', 'arco');

        $this->app->singleton(Clock::class, SystemClock::class);
        $this->app->bind(ArcoRequestRepository::class, EloquentArcoRequestRepository::class);
        $this->app->bind(ConsentRepository::class, EloquentConsentRepository::class);
        $this->app->singleton(EventDispatcher::class, fn (Application $app): EventDispatcher => new LaravelEventDispatcher($app['events']));

        $this->app->singleton(ArcoService::class, fn (Application $app): ArcoService => new ArcoService(
            $app->make(ArcoRequestRepository::class),
            $app->make(Clock::class),
            (int) $app['config']->get('arco.response_business_days', 20),
            (array) $app['config']->get('arco.holidays', []),
            $app->make(EventDispatcher::class),
        ));

        $this->app->singleton(ConsentService::class, fn (Application $app): ConsentService => new ConsentService(
            $app->make(ConsentRepository::class),
            $app->make(Clock::class),
            $app->make(EventDispatcher::class),
        ));

        $this->app->singleton('arco', fn (Application $app): ArcoManager => new ArcoManager($app->make(ArcoService::class)));
        $this->app->alias('arco', ArcoManager::class);

        $this->app->singleton('arco.consent', fn (Application $app): ConsentManager => new ConsentManager($app->make(ConsentService::class)));
        $this->app->alias('arco.consent', ConsentManager::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../../config/arco.php' => $this->app->configPath('arco.php'),
            ], 'arco-config');

            $this->publishes([
                __DIR__ . '/../../database/migrations/create_arco_requests_table.php.stub' => $this->migrationPath('create_arco_requests_table'),
                __DIR__ . '/../../database/migrations/create_consent_records_table.php.stub' => $this->migrationPath('create_consent_records_table'),
            ], 'arco-migrations');

            $this->publishes([
                __DIR__ . '/../../database/migrations/add_sequence_to_consent_records_table.php.stub' => $this->migrationPath('add_sequence_to_consent_records_table'),
            ], 'arco-upgrade-migrations');

            $this->commands([
                PendingRequestsCommand::class,
            ]);
        }
    }

    private function migrationPath(string $name): string
    {
        return $this->app->databasePath('migrations/' . date('Y_m_d_His') . "_{$name}.php");
    }
}
