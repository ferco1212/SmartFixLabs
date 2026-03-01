<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (
            !Schema::hasTable('roles')
            || !Schema::hasTable('permissions')
            || !Schema::hasTable('role_has_permissions')
        ) {
            return;
        }

        $permissionNames = ['users_list', 'users_create', 'users_edit', 'users_delete'];
        $permissionIds = [];

        foreach ($permissionNames as $permissionName) {
            $permission = Permission::findOrCreate($permissionName, 'web');
            $permissionIds[] = $permission->id;
        }

        $ownerRole = Role::findOrCreate('team_owner', 'web');
        if ($permissionIds !== []) {
            $ownerRole->permissions()->syncWithoutDetaching($permissionIds);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        if (
            !Schema::hasTable('roles')
            || !Schema::hasTable('permissions')
            || !Schema::hasTable('role_has_permissions')
        ) {
            return;
        }

        $ownerRole = Role::query()->where('name', 'team_owner')->where('guard_name', 'web')->first();
        if (!$ownerRole) {
            return;
        }

        $permissionNames = ['users_list', 'users_create', 'users_edit', 'users_delete'];
        $permissions = Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', $permissionNames)
            ->pluck('id')
            ->all();

        if ($permissions !== []) {
            $ownerRole->permissions()->detach($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};

