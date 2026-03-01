<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class UserManagementController extends Controller
{
    public function index()
    {
        $this->ensureCoreRolesExist();

        $users = User::with('roles')->orderBy('name')->get();
        $roles = Role::query()
            ->whereIn('name', User::CORE_SPATIE_ROLES)
            ->orderByRaw("CASE name
                WHEN 'super_admin' THEN 1
                WHEN 'team_owner' THEN 2
                WHEN 'team_worker' THEN 3
                WHEN 'individual' THEN 4
                WHEN 'demo' THEN 5
                ELSE 6
            END")
            ->orderBy('name')
            ->get();

        return view('admin.users.index', compact('users', 'roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureCoreRolesExist();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', 'exists:roles,name'],
        ]);

        $selectedRoles = $this->normalizeRoleNames($validated['roles']);
        $legacyRole = User::resolveLegacyRoleFromSpatieRoles($selectedRoles);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $legacyRole,
            'license_type' => 'demo',
            'status' => 'active',
            'max_sessions' => 1,
        ]);

        $user->syncRoles($selectedRoles);
        $this->syncLegacyRoleColumn($user, $selectedRoles);

        return back()->with('success', 'Usuario creado correctamente.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->ensureCoreRolesExist();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'password' => ['nullable', 'string', 'min:8'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', 'exists:roles,name'],
        ]);

        $selectedRoles = $this->normalizeRoleNames($validated['roles']);
        $legacyRole = User::resolveLegacyRoleFromSpatieRoles($selectedRoles);

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $legacyRole,
        ];

        if (!empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);
        $user->syncRoles($selectedRoles);
        $this->syncLegacyRoleColumn($user, $selectedRoles);

        return back()->with('success', 'Usuario actualizado correctamente.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if (auth()->id() === $user->id) {
            return back()->with('error', 'No puedes eliminar tu propio usuario autenticado.');
        }

        if ($this->hasRelatedRecords($user->id)) {
            $user->update([
                'scheduled_for_deletion_at' => now()->addDays(7),
                // Keep login active during grace period; write operations are blocked by middleware.
                'status' => 'active',
            ]);

            DB::table('sessions')->where('user_id', $user->id)->delete();

            return back()->with(
                'success',
                'El usuario tiene registros asociados. Se programo su eliminacion definitiva en 7 dias calendario. Durante ese periodo tendra acceso de solo lectura.'
            );
        }

        $user->delete();

        return back()->with('success', 'Usuario eliminado correctamente.');
    }

    private function hasRelatedRecords(int $userId): bool
    {
        $checks = [
            ['table' => 'repairs', 'column' => 'created_by'],
            ['table' => 'repairs', 'column' => 'technician_id'],
            ['table' => 'quotes', 'column' => 'created_by'],
            ['table' => 'inventory_items', 'column' => 'created_by'],
            ['table' => 'online_products', 'column' => 'created_by'],
            ['table' => 'products', 'column' => 'created_by'],
        ];

        foreach ($checks as $check) {
            if (!Schema::hasTable($check['table']) || !Schema::hasColumn($check['table'], $check['column'])) {
                continue;
            }

            if (DB::table($check['table'])->where($check['column'], $userId)->exists()) {
                return true;
            }
        }

        return false;
    }

    private function ensureCoreRolesExist(): void
    {
        foreach (User::CORE_SPATIE_ROLES as $roleName) {
            Role::findOrCreate($roleName, 'web');
        }
    }

    /**
     * @param array<int, string> $roles
     * @return array<int, string>
     */
    private function normalizeRoleNames(array $roles): array
    {
        $normalized = array_values(array_unique(array_map(
            static fn ($role) => trim((string) $role),
            $roles
        )));

        return array_values(array_filter($normalized, static fn ($role) => $role !== ''));
    }

    /**
     * @param array<int, string> $spatieRoles
     */
    private function syncLegacyRoleColumn(User $user, array $spatieRoles): void
    {
        $legacyRole = User::resolveLegacyRoleFromSpatieRoles($spatieRoles);

        if ($user->role !== $legacyRole) {
            $user->forceFill(['role' => $legacyRole])->save();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
