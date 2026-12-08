<?php

namespace App\Providers;

use App\Contracts\AuthServiceInterface;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AuthServiceInterface::class, AuthService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('access-dashboard', function (User $user) {
            return $user->role === 'admin';
        });

        // Gate 2: Право генерувати фінансові звіти
        Gate::define('image-upload', function (User $user) {
            return in_array($user->role, ['admin', 'manager']);
        });
    }
}
