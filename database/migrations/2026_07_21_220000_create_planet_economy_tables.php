<?php

use App\Models\Permission;
use App\Models\Role;
use App\Support\AdminRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('player_resources', function (Blueprint $table) {
            $table->foreignId('game_round_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
            $table->timestamp('last_synced_at')->nullable()->after('gas');
        });

        DB::table('player_resources')->update([
            'last_synced_at' => now(),
        ]);

        Permission::query()->updateOrCreate(
            ['name' => 'admin.economy.manage'],
            ['label' => 'Manage resource economy settings', 'group' => 'balance'],
        );

        $permissionId = Permission::query()->where('name', 'admin.economy.manage')->value('id');

        if ($permissionId !== null) {
            Role::query()
                ->whereIn('name', [AdminRole::SUPER_ADMIN, AdminRole::GAME_ADMIN, AdminRole::BALANCE_MANAGER])
                ->get()
                ->each(fn (Role $role) => $role->permissions()->syncWithoutDetaching([$permissionId]));
        }
    }

    public function down(): void
    {
        $permissionId = Permission::query()->where('name', 'admin.economy.manage')->value('id');
        if ($permissionId !== null) {
            DB::table('permission_role')->where('permission_id', $permissionId)->delete();
            Permission::query()->whereKey($permissionId)->delete();
        }

        Schema::table('player_resources', function (Blueprint $table) {
            $table->dropConstrainedForeignId('game_round_id');
            $table->dropColumn('last_synced_at');
        });
    }
};
