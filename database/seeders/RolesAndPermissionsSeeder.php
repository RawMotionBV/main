<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\AdminPermission;
use App\Support\AdminRole;
use Illuminate\Database\Seeder;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $permissionMeta = [
            AdminPermission::ACCESS => ['Access admin panel', 'core'],
            AdminPermission::DASHBOARD_VIEW => ['View admin dashboard', 'core'],
            AdminPermission::PLAYERS_VIEW => ['View players', 'players'],
            AdminPermission::PLAYERS_MANAGE => ['Manage players (actions)', 'players'],
            AdminPermission::MISSIONS_MANAGE => ['Manage missions', 'content'],
            AdminPermission::FACTIONS_MANAGE => ['Manage factions', 'content'],
            AdminPermission::SECTORS_MANAGE => ['Manage sectors', 'content'],
            AdminPermission::MINES_MANAGE => ['Manage mining operations', 'balance'],
            AdminPermission::SHIPS_MANAGE => ['Manage ship templates', 'balance'],
            AdminPermission::ENCOUNTERS_MANAGE => ['Manage encounters', 'content'],
            AdminPermission::WORLD_EVENTS_MANAGE => ['Manage world events', 'content'],
            AdminPermission::ROUNDS_MANAGE => ['Manage game rounds', 'balance'],
            AdminPermission::SETTINGS_MANAGE => ['Manage global settings', 'balance'],
            AdminPermission::BALANCE_VIEW => ['View economy & balance dashboard', 'balance'],
            AdminPermission::BALANCE_MANAGE => ['Manage combat & economy balance settings', 'balance'],
            AdminPermission::ECONOMY_MANAGE => ['Manage resource economy settings', 'balance'],
            AdminPermission::ANALYTICS_VIEW => ['View game analytics dashboard', 'balance'],
            AdminPermission::RETENTION_VIEW => ['View cohort & retention dashboard', 'balance'],
            AdminPermission::SUPPORT_VIEW => ['View support & feedback tickets', 'core'],
            AdminPermission::SUPPORT_MANAGE => ['Manage support & feedback tickets', 'core'],
            AdminPermission::MESSAGING_VIEW => ['View player messaging history', 'core'],
            AdminPermission::MESSAGING_SEND => ['Send player announcements/messages', 'core'],
            AdminPermission::HELP_MANAGE => ['Manage help center articles & categories', 'core'],
            AdminPermission::CHANGELOG_VIEW => ['View changelog / patch notes', 'core'],
            AdminPermission::CHANGELOG_MANAGE => ['Manage changelog / patch notes', 'core'],
            AdminPermission::SUGGESTIONS_VIEW => ['View player feature suggestions', 'core'],
            AdminPermission::SUGGESTIONS_MANAGE => ['Manage feature suggestions & roadmap', 'core'],
            AdminPermission::CONTENT_VIEW => ['View news & content articles', 'content'],
            AdminPermission::CONTENT_MANAGE => ['Manage news & content articles', 'content'],
            AdminPermission::LIVEOPS_VIEW => ['View live-ops calendar', 'balance'],
            AdminPermission::LIVEOPS_MANAGE => ['Manage live-ops calendar', 'balance'],
            AdminPermission::SIMULATION_RUN => ['Run economy simulations', 'balance'],
            AdminPermission::LOGS_VIEW => ['View admin logs', 'core'],
            AdminPermission::USERS_MANAGE => ['Manage admin users & roles', 'core'],
            AdminPermission::BATTLES_VIEW => ['View player battles', 'content'],
            AdminPermission::ALLIANCES_VIEW => ['View alliances', 'content'],
            AdminPermission::ALLIANCES_MANAGE => ['Manage alliances & round fees', 'content'],
            AdminPermission::RESEARCH_MANAGE => ['Manage research (future)', 'content'],
            AdminPermission::BUILDINGS_MANAGE => ['Manage buildings (future)', 'content'],
        ];

        $permissionIds = [];
        foreach ($permissionMeta as $name => [$label, $group]) {
            $permissionIds[$name] = Permission::query()->updateOrCreate(
                ['name' => $name],
                ['label' => $label, 'group' => $group],
            )->id;
        }

        $roleMeta = [
            AdminRole::SUPER_ADMIN => 'Super admin',
            AdminRole::GAME_ADMIN => 'Game admin',
            AdminRole::CONTENT_MANAGER => 'Content manager',
            AdminRole::BALANCE_MANAGER => 'Balance manager',
            AdminRole::SUPPORT_VIEWER => 'Support viewer',
        ];

        $roles = [];
        foreach ($roleMeta as $name => $label) {
            $roles[$name] = Role::query()->updateOrCreate(['name' => $name], ['label' => $label]);
        }

        $gameAdminPermissions = [
            AdminPermission::ACCESS,
            AdminPermission::DASHBOARD_VIEW,
            AdminPermission::PLAYERS_VIEW,
            AdminPermission::PLAYERS_MANAGE,
            AdminPermission::MISSIONS_MANAGE,
            AdminPermission::FACTIONS_MANAGE,
            AdminPermission::SECTORS_MANAGE,
            AdminPermission::MINES_MANAGE,
            AdminPermission::SHIPS_MANAGE,
            AdminPermission::ENCOUNTERS_MANAGE,
            AdminPermission::BATTLES_VIEW,
            AdminPermission::ALLIANCES_VIEW,
            AdminPermission::ALLIANCES_MANAGE,
            AdminPermission::WORLD_EVENTS_MANAGE,
            AdminPermission::ROUNDS_MANAGE,
            AdminPermission::SETTINGS_MANAGE,
            AdminPermission::BALANCE_VIEW,
            AdminPermission::ECONOMY_MANAGE,
            AdminPermission::ANALYTICS_VIEW,
            AdminPermission::RETENTION_VIEW,
            AdminPermission::SUPPORT_VIEW,
            AdminPermission::SUPPORT_MANAGE,
            AdminPermission::MESSAGING_VIEW,
            AdminPermission::MESSAGING_SEND,
            AdminPermission::HELP_MANAGE,
            AdminPermission::CHANGELOG_VIEW,
            AdminPermission::CHANGELOG_MANAGE,
            AdminPermission::SUGGESTIONS_VIEW,
            AdminPermission::SUGGESTIONS_MANAGE,
            AdminPermission::CONTENT_VIEW,
            AdminPermission::CONTENT_MANAGE,
            AdminPermission::LIVEOPS_VIEW,
            AdminPermission::LIVEOPS_MANAGE,
            AdminPermission::SIMULATION_RUN,
            AdminPermission::LOGS_VIEW,
        ];

        $contentPermissions = [
            AdminPermission::ACCESS,
            AdminPermission::DASHBOARD_VIEW,
            AdminPermission::MISSIONS_MANAGE,
            AdminPermission::FACTIONS_MANAGE,
            AdminPermission::SECTORS_MANAGE,
            AdminPermission::ENCOUNTERS_MANAGE,
            AdminPermission::BATTLES_VIEW,
            AdminPermission::WORLD_EVENTS_MANAGE,
            AdminPermission::HELP_MANAGE,
            AdminPermission::CHANGELOG_VIEW,
            AdminPermission::CHANGELOG_MANAGE,
            AdminPermission::CONTENT_VIEW,
            AdminPermission::CONTENT_MANAGE,
        ];

        $balancePermissions = [
            AdminPermission::ACCESS,
            AdminPermission::DASHBOARD_VIEW,
            AdminPermission::MINES_MANAGE,
            AdminPermission::SHIPS_MANAGE,
            AdminPermission::ROUNDS_MANAGE,
            AdminPermission::SETTINGS_MANAGE,
            AdminPermission::BALANCE_VIEW,
            AdminPermission::BALANCE_MANAGE,
            AdminPermission::ECONOMY_MANAGE,
            AdminPermission::ANALYTICS_VIEW,
            AdminPermission::RETENTION_VIEW,
            AdminPermission::MESSAGING_VIEW,
            AdminPermission::MESSAGING_SEND,
            AdminPermission::LIVEOPS_VIEW,
            AdminPermission::LIVEOPS_MANAGE,
            AdminPermission::SIMULATION_RUN,
        ];

        $supportPermissions = [
            AdminPermission::ACCESS,
            AdminPermission::DASHBOARD_VIEW,
            AdminPermission::PLAYERS_VIEW,
            AdminPermission::ANALYTICS_VIEW,
            AdminPermission::RETENTION_VIEW,
            AdminPermission::SUPPORT_VIEW,
            AdminPermission::SUGGESTIONS_VIEW,
            AdminPermission::MESSAGING_VIEW,
            AdminPermission::LOGS_VIEW,
        ];

        $roles[AdminRole::SUPER_ADMIN]->permissions()->sync(array_values($permissionIds));

        $roles[AdminRole::GAME_ADMIN]->permissions()->sync(
            $this->idsFor($permissionIds, $gameAdminPermissions)
        );

        $roles[AdminRole::CONTENT_MANAGER]->permissions()->sync(
            $this->idsFor($permissionIds, $contentPermissions)
        );

        $roles[AdminRole::BALANCE_MANAGER]->permissions()->sync(
            $this->idsFor($permissionIds, $balancePermissions)
        );

        $roles[AdminRole::SUPPORT_VIEWER]->permissions()->sync(
            $this->idsFor($permissionIds, $supportPermissions)
        );

        $superAdminRole = $roles[AdminRole::SUPER_ADMIN];

        User::query()->where('is_admin', true)->each(function (User $user) use ($superAdminRole): void {
            $user->roles()->syncWithoutDetaching([$superAdminRole->id]);
        });

        $email = config('galactic.admin.super_admin_email');
        if (is_string($email) && $email !== '') {
            $user = User::query()->where('email', $email)->first();
            if ($user) {
                $user->roles()->syncWithoutDetaching([$superAdminRole->id]);
            }
        }
    }

    /**
     * @param  array<string, int>  $permissionIds
     * @param  list<string>  $names
     * @return list<int>
     */
    private function idsFor(array $permissionIds, array $names): array
    {
        return array_values(array_map(fn (string $name) => $permissionIds[$name], $names));
    }
}
