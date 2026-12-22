<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::define('manage-hr', fn ($user) => in_array($user->role?->name, ['admin', 'payroll'], true));
        Gate::define('admin-only', fn ($user) => $user->role?->name === 'admin');
        Gate::define('has-employee-profile', fn ($user) => $user->employee_id !== null);
    }
}