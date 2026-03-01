<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\RolePermissionMatrix;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $allPermissions = RolePermissionMatrix::permissionNames();

        foreach ($allPermissions as $permissionName) {
            Permission::findOrCreate($permissionName, 'web');
        }

        Role::whereIn('name', ['admin', 'cliente'])->get()->each->delete();

        $superAdminRole = Role::findOrCreate('super_admin', 'web');
        $teamOwnerRole = Role::findOrCreate('team_owner', 'web');
        $teamWorkerRole = Role::findOrCreate('team_worker', 'web');
        $individualRole = Role::findOrCreate('individual', 'web');
        $demoRole = Role::findOrCreate('demo', 'web');
        $templates = RolePermissionMatrix::templates($allPermissions);

        $superAdminRole->syncPermissions($templates['super_admin'] ?? []);
        $teamOwnerRole->syncPermissions($templates['team_owner'] ?? []);
        $teamWorkerRole->syncPermissions($templates['team_worker'] ?? []);
        $individualRole->syncPermissions($templates['individual'] ?? []);
        $demoRole->syncPermissions($templates['demo'] ?? []);

        $superAdminUser = User::updateOrCreate(
            ['email' => 'superadmin@example.com'],
            [
                'recovery_key' => \Illuminate\Support\Str::random(16),
                'name' => 'Super Admin',
                'password' => Hash::make('password'),
                'role' => User::ROLE_SUPER_ADMIN,
                'license_type' => 'super_admin',
                'status' => 'active',
                'max_sessions' => 10,
            ]
        );

        $teamOwnerUser = User::updateOrCreate(
            ['email' => 'teamowner@example.com'],
            [
                'recovery_key' => \Illuminate\Support\Str::random(16),
                'name' => 'Team Owner',
                'password' => Hash::make('password'),
                'role' => User::ROLE_BUSINESS,
                'license_type' => 'team_biz',
                'status' => 'active',
                'max_sessions' => 5,
                'is_public_profile' => true,
                'store_slug' => 'tech-masters',
                'store_display_name' => 'Tech Masters',
                'public_bio' => 'Servicio técnico profesional especializado en reparaciones de placas base y micro-soldadura. Venta de repuestos originales.',
            ]
        );

        $teamWorkerUser = User::updateOrCreate(
            ['email' => 'worker@example.com'],
            [
                'recovery_key' => \Illuminate\Support\Str::random(16),
                'name' => 'Team Worker',
                'password' => Hash::make('password'),
                'role' => User::ROLE_TECH,
                'license_type' => 'team_member',
                'status' => 'active',
                'max_sessions' => 3,
                'parent_id' => $teamOwnerUser->id,
            ]
        );

        $individualUser = User::updateOrCreate(
            ['email' => 'individual@example.com'],
            [
                'recovery_key' => \Illuminate\Support\Str::random(16),
                'name' => 'Individual User',
                'password' => Hash::make('password'),
                'role' => User::ROLE_INDIVIDUAL,
                'license_type' => 'solo',
                'status' => 'active',
                'max_sessions' => 1,
                'is_public_profile' => true,
                'store_slug' => 'juan-tech-repairs',
                'store_display_name' => 'Juan Tech Repairs',
                'public_bio' => 'Técnico independiente especializado en pantallas y baterías de alta calidad. Tu equipo listo en 30 minutos.',
            ]
        );

        $demoUser = User::updateOrCreate(
            ['email' => 'demo@example.com'],
            [
                'recovery_key' => \Illuminate\Support\Str::random(16),
                'name' => 'Demo User',
                'password' => Hash::make('password'),
                'role' => User::ROLE_DEMO,
                'license_type' => 'demo',
                'status' => 'active',
                'max_sessions' => 1,
            ]
        );

        // Backward compatibility with previous demo credentials.
        $legacyAdmin = User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'recovery_key' => \Illuminate\Support\Str::random(16),
                'name' => 'Administrador',
                'password' => Hash::make('password'),
                'role' => User::ROLE_SUPER_ADMIN,
                'license_type' => 'super_admin',
                'status' => 'active',
                'max_sessions' => 10,
            ]
        );

        $legacyCliente = User::updateOrCreate(
            ['email' => 'cliente@example.com'],
            [
                'recovery_key' => \Illuminate\Support\Str::random(16),
                'name' => 'Cliente',
                'password' => Hash::make('password'),
                'role' => User::ROLE_DEMO,
                'license_type' => 'demo',
                'status' => 'active',
                'max_sessions' => 1,
            ]
        );

        $superAdminUser->syncRoles(['super_admin']);
        $teamOwnerUser->syncRoles(['team_owner']);
        $teamWorkerUser->syncRoles(['team_worker']);
        $individualUser->syncRoles(['individual']);
        $demoUser->syncRoles(['demo']);
        $legacyAdmin->syncRoles(['super_admin']);
        $legacyCliente->syncRoles(['demo']);

        // Sync Spatie roles for all existing records based on legacy users.role column.
        User::query()->get()->each(function (User $user) {
            $spatieRole = match ($user->role) {
                User::ROLE_SUPER_ADMIN => 'super_admin',
                User::ROLE_BUSINESS => 'team_owner',
                User::ROLE_TECH => 'team_worker',
                User::ROLE_INDIVIDUAL => 'individual',
                default => 'demo',
            };

            $user->syncRoles([$spatieRole]);
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
