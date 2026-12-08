<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Pagination\Paginator;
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
        // Every ability is a permission slug (see Permission::CATALOG). Super Admins hold all of them;
        // inactive users hold none. Returning null leaves the decision to any explicit gate (default: deny).
        Gate::before(fn (User $user, string $ability) => $user->hasPermission($ability) ?: null);

        Gate::define('super-admin', fn (User $user) => $user->is_active && $user->isSuperAdmin());

        Paginator::defaultView('admin.partials.pagination');
    }
}
