<?php

namespace App\Models\Concerns;

use App\Models\Role;
use App\Support\AdminPermission;
use App\Support\AdminRole;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Schema;

trait HasAdminRoles
{
    /**
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function hasRole(string $roleName): bool
    {
        if ($this->relationLoaded('roles')) {
            return $this->roles->contains('name', $roleName);
        }

        return $this->roles()->where('name', $roleName)->exists();
    }

    public function hasAnyRole(string ...$roleNames): bool
    {
        foreach ($roleNames as $roleName) {
            if ($this->hasRole($roleName)) {
                return true;
            }
        }

        return false;
    }

    public function hasAdminPermission(string $permission): bool
    {
        if (! Schema::hasTable('roles')) {
            return false;
        }

        if ($this->hasRole(AdminRole::SUPER_ADMIN)) {
            return true;
        }

        return $this->roles()
            ->whereHas('permissions', fn ($query) => $query->where('name', $permission))
            ->exists();
    }

    public function canAccessAdminPanel(): bool
    {
        if (! Schema::hasTable('roles')) {
            return (bool) ($this->attributes['is_admin'] ?? false);
        }

        if ($this->hasAdminPermission(AdminPermission::ACCESS)) {
            return true;
        }

        return (bool) ($this->attributes['is_admin'] ?? false);
    }

    /**
     * @param  list<int>  $roleIds
     */
    public function syncAdminRoles(array $roleIds): void
    {
        $this->roles()->sync($roleIds);
        $this->unsetRelation('roles');
    }
}
