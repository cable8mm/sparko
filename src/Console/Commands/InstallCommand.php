<?php

declare(strict_types=1);

namespace Cable8mm\Sparko\Console\Commands;

use Illuminate\Console\Command;

class InstallCommand extends Command
{
    protected $signature = 'sparko:install {--force : Overwrite the published files}';

    protected $description = 'Publish the Sparko configuration, migrations, views, and portal assets.';

    public function handle(): int
    {
        $force = (bool) $this->option('force');

        $tags = [
            'sparko-config' => 'configuration',
            'sparko-migrations' => 'migrations',
            'sparko-views' => 'views',
            'sparko-assets' => 'portal assets',
        ];

        foreach ($tags as $tag => $label) {
            $this->components->task($label, function () use ($tag, $force): void {
                $this->callSilently('vendor:publish', array_filter([
                    '--tag' => $tag,
                    '--force' => $force ?: null,
                ]));
            });
        }

        $this->components->info('Sparko is installed.');
        $this->line('Next steps:');
        $this->line('  1. Implement Cable8mm\Sparko\Contracts\BillableEntity on the billable model.');
        $this->line('  2. Set SPARKO_BILLABLE_MODEL to that model class.');
        $this->line('  3. Run php artisan migrate.');
        $this->line('  4. Run a queue worker and a cache store that supports atomic locks.');

        return self::SUCCESS;
    }
}
