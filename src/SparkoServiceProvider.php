<?php

declare(strict_types=1);

namespace Cable8mm\Sparko;

use Cable8mm\LaravelPortone\Events\PaymentCompleted;
use Cable8mm\Sparko\Console\Commands\ChargeRenewalsCommand;
use Cable8mm\Sparko\Console\Commands\InstallCommand;
use Cable8mm\Sparko\Http\Middleware\EnsureBillableAccess;
use Cable8mm\Sparko\Listeners\EndSubscriptionBeforeBillableDeletion;
use Cable8mm\Sparko\Listeners\SendInvoiceAfterPayment;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class SparkoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/sparko.php', 'sparko');
        $this->mergeConfigFrom(__DIR__.'/../config/plans.php', 'plans');
        $this->mergeConfigFrom(__DIR__.'/../config/discounts.php', 'discounts');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views/sparko', 'sparko');

        $this->registerRoutes();
        $this->registerListeners();
        $this->registerSchedule();

        if ($this->app->runningInConsole()) {
            $this->registerPublishing();

            $this->commands([
                InstallCommand::class,
                ChargeRenewalsCommand::class,
            ]);
        }
    }

    private function registerRoutes(): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        Route::middleware($this->routeMiddleware())
            ->prefix(trim((string) config('sparko.path', 'billing'), '/'))
            ->name('sparko.')
            ->group(__DIR__.'/Http/routes.php');
    }

    /**
     * @return array<int, string>
     */
    private function routeMiddleware(): array
    {
        $configured = config('sparko.middleware', ['web', 'auth', EnsureBillableAccess::class]);

        return is_array($configured) ? array_values($configured) : ['web', 'auth', EnsureBillableAccess::class];
    }

    private function registerListeners(): void
    {
        Event::listen(PaymentCompleted::class, SendInvoiceAfterPayment::class);

        $billableModel = config('sparko.billable_model');

        if (is_string($billableModel) && class_exists($billableModel)) {
            $billableModel::deleting(EndSubscriptionBeforeBillableDeletion::class);
        }
    }

    private function registerSchedule(): void
    {
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('sparko:charge-renewals')
                ->everyFiveMinutes()
                ->withoutOverlapping();
        });
    }

    private function registerPublishing(): void
    {
        $this->publishes([
            __DIR__.'/../config/sparko.php' => config_path('sparko.php'),
            __DIR__.'/../config/plans.php' => config_path('plans.php'),
            __DIR__.'/../config/discounts.php' => config_path('discounts.php'),
        ], 'sparko-config');

        $this->publishesMigrations($this->unpublishedMigrations(), 'sparko-migrations');

        $this->publishes([
            __DIR__.'/../resources/views/sparko' => resource_path('views/vendor/sparko'),
        ], 'sparko-views');

        $this->publishes([
            __DIR__.'/../dist' => public_path('vendor/sparko'),
        ], 'sparko-assets');
    }

    /**
     * The package migrations the host application has not published yet.
     *
     * vendor:publish rewrites the date prefix on every run, so an already
     * published migration is recognised by its name without the date prefix.
     *
     * @return array<string, string>
     */
    private function unpublishedMigrations(): array
    {
        $paths = [];

        foreach (glob(__DIR__.'/Database/Migrations/*.php') ?: [] as $source) {
            $file = basename($source);
            $name = (string) preg_replace('/^\d{4}_\d{2}_\d{2}_\d{6}_/', '', $file);

            if ((glob(database_path('migrations/*_'.$name)) ?: []) !== []) {
                continue;
            }

            $paths[$source] = database_path('migrations/'.$file);
        }

        return $paths;
    }
}
