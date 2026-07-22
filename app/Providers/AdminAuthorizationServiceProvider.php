<?php

namespace App\Providers;

use App\Models\User;
use App\Support\AdminPermission;
use App\Support\AdminRole;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AdminAuthorizationServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::before(function (User $user, string $ability) {
            if (! str_starts_with($ability, 'admin.')) {
                return null;
            }

            if ($user->hasRole(AdminRole::SUPER_ADMIN)) {
                return true;
            }

            return null;
        });

        foreach (AdminPermission::all() as $permission) {
            Gate::define($permission, fn (User $user): bool => $user->hasAdminPermission($permission));
        }
    }
}
