<?php

declare(strict_types=1);

namespace Tests\Feature;

use Cable8mm\Sparko\Console\Commands\InstallCommand;
use Cable8mm\Sparko\SparkoServiceProvider;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Tests\TestCase;

class SparkoPackageTest extends TestCase
{
    public function test_the_service_provider_registers_the_portal_routes_from_the_package(): void
    {
        $route = Route::getRoutes()->getByName('sparko.portal');

        $this->assertNotNull($route);
        $this->assertSame('billing/{billable}', $route->uri());
        $this->assertContains('web', $route->gatherMiddleware());
    }

    public function test_the_service_provider_registers_the_package_commands(): void
    {
        $commands = Artisan::all();

        $this->assertArrayHasKey('sparko:install', $commands);
        $this->assertArrayHasKey('sparko:charge-renewals', $commands);
    }

    public function test_the_installer_publishes_the_portone_migrations_too(): void
    {
        $tags = InstallCommand::publishTags();

        $this->assertArrayHasKey('portone-migrations', $tags);
        $this->assertArrayHasKey('sparko-migrations', $tags);
        $this->assertArrayHasKey('sparko-config', $tags);
        $this->assertArrayHasKey('sparko-views', $tags);
        $this->assertArrayHasKey('sparko-assets', $tags);
    }

    public function test_the_service_provider_publishes_configuration_migrations_views_and_assets(): void
    {
        $this->assertPublishesTo('sparko-config', config_path('sparko.php'));
        $this->assertPublishesTo('sparko-config', config_path('plans.php'));
        $this->assertPublishesTo('sparko-config', config_path('discounts.php'));
        $this->assertPublishesTo('sparko-views', resource_path('views/vendor/sparko'));
        $this->assertPublishesTo('sparko-assets', public_path('vendor/sparko'));

        $migrations = ServiceProvider::pathsToPublish(SparkoServiceProvider::class, 'sparko-migrations');

        $this->assertNotEmpty($migrations);

        foreach ($migrations as $source => $destination) {
            $this->assertStringContainsString('Database/Migrations', $source);
            $this->assertStringStartsWith(database_path('migrations').'/', $destination);
        }
    }

    public function test_the_package_ships_prebuilt_portal_assets(): void
    {
        $this->assertFileExists(dirname(__DIR__, 2).'/dist/portal.css');
        $this->assertFileExists(dirname(__DIR__, 2).'/dist/portal.js');
    }

    public function test_the_package_ships_its_migrations_from_the_package_directory(): void
    {
        $package = glob(dirname(__DIR__, 2).'/src/Database/Migrations/*.php') ?: [];

        $this->assertNotEmpty($package);

        foreach ($package as $file) {
            $this->assertFileExists($file);
        }

        $this->assertContains(
            dirname(__DIR__, 2).'/src/Database/Migrations/2026_12_10_000000_create_sparko_billing_details_table.php',
            $package,
        );
    }

    private function assertPublishesTo(string $tag, string $destination): void
    {
        $published = ServiceProvider::pathsToPublish(SparkoServiceProvider::class, $tag);

        $this->assertContains($destination, array_values($published), sprintf('Tag [%s] does not publish to [%s].', $tag, $destination));
    }
}
