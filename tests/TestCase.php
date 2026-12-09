<?php

namespace Tests;

use Cable8mm\LaravelPortone\PortOneServiceProvider;
use Cable8mm\Sparko\Http\Middleware\EnsureActiveSubscription;
use Cable8mm\Sparko\SparkoServiceProvider;
use Illuminate\Foundation\Application;
use Orchestra\Testbench\TestCase as BaseTestCase;
use ReflectionClass;
use Workbench\App\Models\User;

use function Orchestra\Testbench\default_migration_path;

abstract class TestCase extends BaseTestCase
{
    /**
     * @param  Application  $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            PortOneServiceProvider::class,
            SparkoServiceProvider::class,
        ];
    }

    /**
     * @param  Application  $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite.database', ':memory:');
        $app['config']->set('cache.default', 'database');
        $app['config']->set('queue.default', 'database');
        $app['config']->set('mail.default', 'log');
        $app['config']->set('session.driver', 'array');
        $app['config']->set('sparko.billable_model', User::class);
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(default_migration_path());
        $this->loadMigrationsFrom(__DIR__.'/../src/Database/Migrations');

        $portoneMigrations = dirname((new ReflectionClass(PortOneServiceProvider::class))->getFileName(), 2).'/database/migrations';

        $this->loadMigrationsFrom($portoneMigrations);
    }

    protected function defineRoutes($router): void
    {
        $router->get('/login', fn () => response('sign-in'))->name('login');

        $router->middleware(['auth', EnsureActiveSubscription::class])
            ->get('/member', fn () => response('member'))
            ->name('member');
    }
}
