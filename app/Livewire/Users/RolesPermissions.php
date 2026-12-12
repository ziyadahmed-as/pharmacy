<?php

namespace App\Livewire\Users;

use App\Enums\Role as RoleEnum;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Permissions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/**
 * Roles & Permissions overview page.
 *
 * Shows every role, the permissions assigned to it (from the static registry),
 * and the users currently holding each role. Authorized administrators may
 * view the full permission matrix grouped by module.
 *
 * Write operations (assigning/revoking roles on a specific user) are handled
 * by the Users\Index modals so the approval flow is preserved.
 *
 * @uc UC-35 @fr FR-8.2 @br BR-14
 */
class RolesPermissions extends Component
{
    /** Currently expanded role slug, or '' for the overview. */
    public string $activeRole = '';

    public function mount(): void
    {
        Gate::authorize('users.view');
    }

    public function selectRole(string $slug): void
    {
        Gate::authorize('users.view');
        $this->activeRole = ($this->activeRole === $slug) ? '' : $slug;
    }

    public function render()
    {
        Gate::authorize('users.view');

        // Build the full permission matrix grouped by module for each role.
        $matrix = Permissions::matrix();

        // Group permissions by module.
        $byModule = [];
        foreach ($matrix as $permName => $def) {
            $module = $def['module'];
            $byModule[$module][$permName] = $def;
        }
        ksort($byModule);

        // For each RoleEnum, pre-compute which permissions it has.
        $rolePerms = [];
        foreach (RoleEnum::cases() as $role) {
            $rolePerms[$role->value] = array_flip(Permissions::forRole($role, activeOnly: false));
        }

        // Load Role models with user counts.
        $roles = Role::withCount('users')->orderByRaw("FIELD(slug, 'system_admin','owner','pharmacy_manager','pharmacy_staff')")->get();

        // Users for the expanded role.
        $roleUsers = collect();
        if ($this->activeRole !== '') {
            $roleUsers = User::whereHas('roles', fn ($q) => $q->where('slug', $this->activeRole))
                ->where('account_status', '!=', 'rejected')
                ->with('staff')
                ->orderBy('name')
                ->get();
        }

        return view('livewire.users.roles-permissions', compact(
            'roles',
            'byModule',
            'rolePerms',
            'roleUsers',
        ))->layout('layouts.app', ['title' => __('nav.roles_permissions')]);
    }
}
