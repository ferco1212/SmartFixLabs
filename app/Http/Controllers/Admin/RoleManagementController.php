<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\RolePermissionMatrix;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleManagementController extends Controller
{
    /**
     * @var array<int, string>
     */
    private array $protectedRoles = User::CORE_SPATIE_ROLES;

    public function index()
    {
        foreach ($this->protectedRoles as $roleName) {
            Role::findOrCreate($roleName, 'web');
        }

        $roles = Role::with('permissions')->orderBy('name')->get();
        $permissions = Permission::orderBy('name')->get();
        $permissionGroups = $permissions
            ->groupBy(static function (Permission $permission): string {
                [$module] = explode('_', $permission->name, 2);

                return strtoupper((string) $module);
            })
            ->sortKeys();
        $defaultPermissionTemplates = $this->defaultPermissionTemplates($permissions->pluck('name')->all());
        $rolesWithDefaultTemplate = array_keys($defaultPermissionTemplates);

        $protectedRoles = $this->protectedRoles;

        return view(
            'admin.roles.index',
            compact(
                'roles',
                'permissions',
                'protectedRoles',
                'permissionGroups',
                'rolesWithDefaultTemplate'
            )
        );
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:roles,name'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $role = Role::create([
            'name' => $validated['name'],
            'guard_name' => 'web',
        ]);

        $role->syncPermissions($validated['permissions'] ?? []);

        return back()->with('success', 'Rol creado correctamente.');
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        if (in_array($role->name, $this->protectedRoles, true) && $request->input('name') !== $role->name) {
            return back()->with('error', 'No se puede renombrar un rol base del sistema.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:roles,name,' . $role->id],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $role->update([
            'name' => $validated['name'],
        ]);

        $role->syncPermissions($validated['permissions'] ?? []);

        return back()->with('success', 'Rol actualizado correctamente.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        if (in_array($role->name, $this->protectedRoles, true) || $role->name === 'admin') {
            return back()->with('error', 'No se puede eliminar un rol base del sistema.');
        }

        $role->delete();

        return back()->with('success', 'Rol eliminado correctamente.');
    }

    public function restoreDefaults(Role $role): RedirectResponse
    {
        $templates = $this->defaultPermissionTemplates(Permission::query()->pluck('name')->all());

        if (!array_key_exists($role->name, $templates)) {
            return back()->with('error', 'Este rol no tiene una plantilla predeterminada.');
        }

        $role->syncPermissions($templates[$role->name]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return back()->with('success', "Permisos del rol {$role->name} restaurados a valores predeterminados.");
    }

    /**
     * @param array<int, string> $availablePermissions
     * @return array<string, array<int, string>>
     */
    private function defaultPermissionTemplates(array $availablePermissions): array
    {
        return RolePermissionMatrix::templates($availablePermissions);
    }
}
