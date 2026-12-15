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
                [
                    'id' => 'team',
                    'name' => '팀',
                    'description' => '좌석 단위로 과금되는 요금제입니다.',
                    'prices' => ['monthly' => 4900, 'yearly' => 49000],
                    'trial_days' => 7,
                    'features' => [
                        'included' => ['프로젝트 무제한', '팀 멤버 (좌석별)', '우선 지원'],
                        'unavailable' => [],
                    ],
                    'options' => ['projects' => -1, 'team_members' => -1, 'priority_support' => true],
                    'eligibility' => [],
                    'incentive' => null,
                    'archived' => false,
                    'seat_pricing' => ['enabled' => true, 'unit_price' => 4900],
                ],
                [
                    'id' => 'legacy',
                    'name' => '레거시',
                    'description' => '신규 가입이 중단된 요금제입니다.',
                    'prices' => ['monthly' => 7900, 'yearly' => 79000],
                    'trial_days' => 0,
                    'features' => [
                        'included' => ['프로젝트 10개'],
                        'unavailable' => ['팀 멤버 초대', '우선 지원'],
                    ],
                    'options' => ['projects' => 10, 'team_members' => 0, 'priority_support' => false],
                    'eligibility' => [],
                    'incentive' => null,
                    'archived' => true,
                    'seat_pricing' => ['enabled' => false],
                ],
            ]);
        }

        if (empty($this->app['config']->get('discounts.codes'))) {
            $this->app['config']->set('discounts.enabled', true);
            $this->app['config']->set('discounts.codes', [
                [
                    'code' => 'WELCOME10',
                    'type' => 'percentage',
                    'value' => 10,
                    'duration' => 'charges',
                    'charges' => 3,
                    'eligibility' => [],
                    'active_from' => null,
                    'active_until' => null,
                ],
                [
                    'code' => 'SPARKO5000',
                    'type' => 'fixed',
                    'value' => 5000,
                    'duration' => 'once',
                    'charges' => null,
                    'eligibility' => ['plan_ids' => ['pro']],
                    'active_from' => null,
                    'active_until' => null,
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
