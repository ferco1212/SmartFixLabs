<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('AdminUserSeeder omitido en produccion por seguridad.');
            return;
        }

        // 1. Super Admin
        User::create([
            'name' => 'Alex SuperAdmin',
            'email' => 'admin@smartfixlabs.com',
            'password' => Hash::make('admin123'),
            'role' => 'super_admin',
            'license_type' => 'super_admin',
            'status' => 'active',
            'max_sessions' => 10,
            'license_expires_at' => now()->addYears(10),
        ]);

        // 2. Solo License (Freelancer)
        User::create([
            'name' => 'Juan Freelancer',
            'email' => 'solo@smartfixlabs.com',
            'password' => Hash::make('solo123'),
            'role' => 'tech',
            'license_type' => 'solo',
            'status' => 'active',
            'max_sessions' => 3,
            'license_expires_at' => now()->addYear(),
        ]);

        // 3. Team License (Workshop Owner)
        $teamOwner = User::create([
            'name' => 'Carlos Taller',
            'email' => 'team@smartfixlabs.com',
            'password' => Hash::make('team123'),
            'role' => 'talle', // Admin of his own workshop
            'license_type' => 'team_biz',
            'status' => 'active',
            'max_sessions' => 10,
            'license_expires_at' => now()->addYear(),
        ]);

        // 4. Team Member (Employee)
        User::create([
            'name' => 'Ana Empleada',
            'email' => 'employee@smartfixlabs.com',
            'password' => Hash::make('emp123'),
            'role' => 'tech',
            'license_type' => 'team_member',
            'parent_id' => $teamOwner->id, // Linked to Carlos Taller
            'status' => 'active',
            'max_sessions' => 3,
            'license_expires_at' => now()->addYear(),
        ]);

        // 5. Demo User
        User::create([
            'name' => 'Usuario Demo',
            'email' => 'demo@smartfixlabs.com',
            'password' => Hash::make('demo123'),
            'role' => 'demo', // New role
            'license_type' => 'demo',
            'status' => 'active',
            'max_sessions' => 1,
            'license_expires_at' => now()->addMonth(),
        ]);
        
        $this->command->info('Usuarios creados:');
        $this->command->info('- SuperAdmin: admin@smartfixlabs.com / admin123');
        $this->command->info('- Solo (3 sesiones): solo@smartfixlabs.com / solo123');
        $this->command->info('- Team Owner: team@smartfixlabs.com / team123');
        $this->command->info('- Team Employee: employee@smartfixlabs.com / emp123');
        $this->command->info('- Demo User: demo@smartfixlabs.com / demo123');
    }
}
