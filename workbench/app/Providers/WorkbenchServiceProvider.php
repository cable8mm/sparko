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

        if (empty($this->app['config']->get('plans.plans'))) {
            $this->app['config']->set('plans.plans', [
                [
                    'id' => 'basic',
                    'name' => '베이직',
                    'description' => '개인 프로젝트를 위한 요금제입니다.',
                    'prices' => ['monthly' => 9900, 'yearly' => 99000],
                    'trial_days' => 7,
                    'features' => [
                        'included' => ['프로젝트 3개', '월간 사용 리포트'],
                        'unavailable' => ['팀 멤버 초대', '우선 지원'],
                    ],
                    'options' => ['projects' => 3, 'team_members' => 0, 'priority_support' => false],
                    'eligibility' => [],
                    'incentive' => null,
                    'archived' => false,
                    'seat_pricing' => ['enabled' => false],
                ],
                [
                    'id' => 'pro',
                    'name' => '프로',
                    'description' => '팀이 함께 쓰는 요금제입니다.',
                    'prices' => ['monthly' => 19900, 'yearly' => 199000],
                    'trial_days' => 7,
                    'features' => [
                        'included' => ['프로젝트 20개', '팀 멤버 10명', '우선 지원'],
                        'unavailable' => [],
                    ],
                    'options' => ['projects' => 20, 'team_members' => 10, 'priority_support' => true],
                    'eligibility' => [],
                    'incentive' => '연간 결제 시 2개월 무료',
                    'archived' => false,
                    'seat_pricing' => ['enabled' => false],
                ],
            ]);
        }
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
