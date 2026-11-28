<?php

namespace App\Providers;

use App\Models\Admin;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Admin permissions: superadmin bypass, staff need explicit `module.action`.
        Gate::before(fn ($user, string $ability) => $user instanceof Admin ? $user->allows($ability) : null);
    }
}
