<?php

namespace App\Http\Controllers\Admin;

use App\Models\Role;
use App\Models\User;
use App\Support\AdminPermission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminStaffController extends AdminController
{
    public function index(): View
    {
        $this->authorizeAdmin(AdminPermission::USERS_MANAGE);

        return view('admin.staff.index', [
            'staff' => User::query()
                ->whereHas('roles')
                ->with('roles')
                ->orderBy('name')
                ->get(),
            'roles' => Role::query()->orderBy('label')->get(),
        ]);
    }

    public function edit(User $user): View
    {
        $this->authorizeAdmin(AdminPermission::USERS_MANAGE);

        $user->load('roles');

        return view('admin.staff.edit', [
            'user' => $user,
            'roles' => Role::query()->orderBy('label')->get(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorizeAdmin(AdminPermission::USERS_MANAGE);

        $payload = $request->validate([
            'role_ids' => ['nullable', 'array'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
        ]);

        $user->syncAdminRoles($payload['role_ids'] ?? []);

        return redirect()
            ->route('admin.staff.edit', $user)
            ->with('status', __('Roles updated.'));
    }
}
