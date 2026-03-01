<?php

namespace App\Support;

final class RolePermissionMatrix
{
    /**
     * @return array<int, string>
     */
    public static function permissionNames(): array
    {
        $modules = [
            'table',
            'dashboard',
            'reception',
            'repairs',
            'inventory',
            'ecommerce',
            'quotes',
            'roles',
            'users',
        ];

        $operations = ['list', 'create', 'edit', 'delete'];
        $permissions = [];

        foreach ($modules as $module) {
            foreach ($operations as $operation) {
                $permissions[] = "{$module}_{$operation}";
            }
        }

        return $permissions;
    }

    /**
     * @param array<int, string> $availablePermissions
     * @return array<string, array<int, string>>
     */
    public static function templates(array $availablePermissions): array
    {
        $allPermissions = array_values(array_unique($availablePermissions));
        $operationalModules = ['table', 'reception', 'repairs', 'inventory', 'ecommerce', 'quotes'];
        $operationalCrudPermissions = self::permissionsForModules($operationalModules, ['list', 'create', 'edit', 'delete']);
        $userManagementPermissions = self::permissionsForModules(['users'], ['list', 'create', 'edit', 'delete']);
        $workerPermissions = array_merge(['dashboard_list'], $operationalCrudPermissions);

        $templates = [
            'super_admin' => $allPermissions,
            'team_owner' => array_merge(['dashboard_list'], $operationalCrudPermissions, $userManagementPermissions),
            'team_worker' => $workerPermissions,
            'individual' => $workerPermissions,
            'demo' => [
                'table_list',
                'dashboard_list',
            ],
        ];

        foreach ($templates as $roleName => $permissionNames) {
            $templates[$roleName] = array_values(array_intersect($permissionNames, $allPermissions));
        }

        return $templates;
    }

    /**
     * @return array<int, string>
     */
    private static function permissionsForModules(array $modules, array $operations): array
    {
        $permissions = [];

        foreach ($modules as $module) {
            foreach ($operations as $operation) {
                $permissions[] = "{$module}_{$operation}";
            }
        }

        return $permissions;
    }
}
