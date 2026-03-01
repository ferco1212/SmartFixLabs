<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\License;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RoleAndUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('RoleAndUserSeeder omitido en produccion por seguridad.');
            return;
        }

        // 1. Super Admin
        $superAdmin = User::firstOrCreate(
            ['email' => 'admin@smartfixlabs.com'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('password'),
                'role' => 'super_admin',
                'status' => 'active',
                'license_type' => 'super_admin',
            ]
        );

        // 2. Talle (Workshop/Business)
        $talle = User::firstOrCreate(
            ['email' => 'talle@smartfixlabs.com'],
            [
                'name' => 'Taller Demo',
                'password' => Hash::make('password'),
                'role' => 'talle',
                'status' => 'active',
                'license_type' => 'team_biz',
                'max_sessions' => 5,
            ]
        );

        // 3. Individual
        User::firstOrCreate(
            ['email' => 'individual@smartfixlabs.com'],
            [
                'name' => 'Individual User',
                'password' => Hash::make('password'),
                'role' => 'individual',
                'status' => 'active',
                'license_type' => 'solo',
                'max_sessions' => 1,
            ]
        );

        // 4. Tech (Employee of Talle)
        User::firstOrCreate(
            ['email' => 'tech@smartfixlabs.com'],
            [
                'name' => 'Technician User',
                'password' => Hash::make('password'),
                'role' => 'tech',
                'status' => 'active',
                'parent_id' => $talle->id, // Belongs to Taller
                'license_type' => 'team_member',
            ]
        );

        // 5. Demo
        User::firstOrCreate(
            ['email' => 'demo@smartfixlabs.com'],
            [
                'name' => 'Demo User',
                'password' => Hash::make('password'),
                'role' => 'demo',
                'status' => 'active',
                'license_type' => 'demo',
                'license_expires_at' => now()->addDays(7),
            ]
        );

        // Create a sample license for testing
        License::create([
            'key' => 'LICENSE-' . strtoupper(Str::random(10)),
            'type' => 'team_biz',
            'duration_days' => 365, // 1 year
            'price' => 199.99,
            'status' => 'active',
            'generated_by' => $superAdmin->id,
        ]);
    }
}
