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

        $ownerRole = Role::query()->where('name', 'team_owner')->first();
        if (!$ownerRole) {
            return;
        }

        $permissionNames = ['users_list', 'users_create', 'users_edit', 'users_delete'];
        $permissions = Permission::query()
            ->whereIn('name', $permissionNames)
            ->pluck('name')
            ->all();

        if ($permissions === []) {
            return;
        }

        $ownerRole->givePermissionTo($permissions);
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

        $ownerRole = Role::query()->where('name', 'team_owner')->first();
        if (!$ownerRole) {
            return;
        }

        $permissionNames = ['users_list', 'users_create', 'users_edit', 'users_delete'];
        $permissions = Permission::query()
            ->whereIn('name', $permissionNames)
            ->pluck('name')
            ->all();

        if ($permissions === []) {
            return;
        }

        $ownerRole->revokePermissionTo($permissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};

