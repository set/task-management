<?php

namespace App\Providers;

use App\Repositories\TaskRepository;
use App\Repositories\TeamRepository;
use App\Repositories\UserRepository;
use App\Services\TaskService;
use App\Services\TeamService;
use App\Services\UserService;
use App\Services\MailService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Repository bindings
        $this->app->singleton(TaskRepository::class);
        $this->app->singleton(TeamRepository::class);
        $this->app->singleton(UserRepository::class);

        // Service bindings
        $this->app->singleton(TaskService::class);
        $this->app->singleton(TeamService::class);
        $this->app->singleton(UserService::class);
        $this->app->singleton(MailService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
