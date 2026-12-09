<?php

namespace Workbench\App\Providers;

use Cable8mm\LaravelPortone\PortOneServiceProvider;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Support\ServiceProvider;
use ReflectionClass;
use Workbench\App\Models\User;

class WorkbenchServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app['config']->set('sparko.billable_model', User::class);
        $this->app['config']->set('auth.providers.users.model', User::class);
    }

    /**
     * Bootstrap services.
     *
     * The package ships publishable migrations instead of loading them, so
     * the workbench application loads them directly to serve locally.
     */
    public function boot(): void
    {
        $root = dirname(__DIR__, 3);

        $this->app[ViewFactory::class]->addLocation($root.'/workbench/resources/views');

        $this->loadMigrationsFrom($root.'/src/Database/Migrations');

        $portoneMigrations = dirname((new ReflectionClass(PortOneServiceProvider::class))->getFileName(), 2).'/database/migrations';

        $this->loadMigrationsFrom($portoneMigrations);
    }
}
