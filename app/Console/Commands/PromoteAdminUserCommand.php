<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use App\Support\AdminRole;
use Illuminate\Console\Command;

class PromoteAdminUserCommand extends Command
{
    protected $signature = 'galactic:promote-admin {email : User email} {--role=super_admin : Role name to assign}';

    protected $description = 'Assign an admin role to a user (default: super_admin)';

    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('User not found.');

            return self::FAILURE;
        }

        $roleName = (string) $this->option('role');
        $role = Role::query()->where('name', $roleName)->first();

        if (! $role) {
            $this->error('Role not found. Run: php artisan db:seed --class=RolesAndPermissionsSeeder');

            return self::FAILURE;
        }

        $user->roles()->syncWithoutDetaching([$role->id]);

        if ($roleName === AdminRole::SUPER_ADMIN) {
            $user->forceFill(['is_admin' => true])->save();
        }

        $this->info("Assigned role [{$roleName}] to {$user->email}.");

        return self::SUCCESS;
    }
}
