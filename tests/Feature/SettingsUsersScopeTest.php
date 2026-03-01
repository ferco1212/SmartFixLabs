<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class SettingsUsersScopeTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;
    protected string $seeder = RbacSeeder::class;

    public function test_team_owner_only_sees_own_workers(): void
    {
        $ownerA = User::factory()->create(['role' => User::ROLE_BUSINESS]);
        $ownerA->syncRoles(['team_owner']);

        $ownerB = User::factory()->create(['role' => User::ROLE_BUSINESS]);
        $ownerB->syncRoles(['team_owner']);

        User::factory()->create([
            'name' => 'Worker A1',
            'email' => 'worker-a1@example.com',
            'role' => User::ROLE_TECH,
            'parent_id' => $ownerA->id,
        ])->syncRoles(['team_worker']);

        User::factory()->create([
            'name' => 'Worker B1',
            'email' => 'worker-b1@example.com',
            'role' => User::ROLE_TECH,
            'parent_id' => $ownerB->id,
        ])->syncRoles(['team_worker']);

        $response = $this->actingAs($ownerA)->get('/settings/users');

        $response->assertOk();
        $response->assertSee('worker-a1@example.com');
        $response->assertDontSee('worker-b1@example.com');
    }

    public function test_team_owner_cannot_toggle_worker_from_other_team(): void
    {
        $ownerA = User::factory()->create(['role' => User::ROLE_BUSINESS]);
        $ownerA->syncRoles(['team_owner']);

        $ownerB = User::factory()->create(['role' => User::ROLE_BUSINESS]);
        $ownerB->syncRoles(['team_owner']);

        $foreignWorker = User::factory()->create([
            'role' => User::ROLE_TECH,
            'parent_id' => $ownerB->id,
            'status' => 'active',
        ]);
        $foreignWorker->syncRoles(['team_worker']);

        $response = $this->actingAs($ownerA)->patch("/settings/users/{$foreignWorker->id}/toggle");

        $response->assertStatus(404);
    }

    public function test_legacy_business_owner_without_spatie_role_can_access_users_settings(): void
    {
        $legacyOwner = User::factory()->create([
            'role' => User::ROLE_BUSINESS,
        ]);

        User::factory()->create([
            'role' => User::ROLE_TECH,
            'parent_id' => $legacyOwner->id,
        ]);

        $response = $this->actingAs($legacyOwner)->get('/settings/users');

        $response->assertOk();
    }

    public function test_non_owner_user_cannot_access_users_settings(): void
    {
        $teamWorker = User::factory()->create([
            'role' => User::ROLE_TECH,
        ]);
        $teamWorker->syncRoles(['team_worker']);

        $response = $this->actingAs($teamWorker)->get('/settings/users');

        $response->assertForbidden();
    }

    public function test_super_admin_sees_workers_from_all_teams(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $superAdmin->syncRoles(['super_admin']);

        $ownerA = User::factory()->create(['role' => User::ROLE_BUSINESS]);
        $ownerA->syncRoles(['team_owner']);

        $ownerB = User::factory()->create(['role' => User::ROLE_BUSINESS]);
        $ownerB->syncRoles(['team_owner']);

        User::factory()->create([
            'name' => 'Worker A Global',
            'email' => 'worker-a-global@example.com',
            'role' => User::ROLE_TECH,
            'parent_id' => $ownerA->id,
        ])->syncRoles(['team_worker']);

        User::factory()->create([
            'name' => 'Worker B Global',
            'email' => 'worker-b-global@example.com',
            'role' => User::ROLE_TECH,
            'parent_id' => $ownerB->id,
        ])->syncRoles(['team_worker']);

        $response = $this->actingAs($superAdmin)->get('/settings/users');

        $response->assertOk();
        $response->assertSee('worker-a-global@example.com');
        $response->assertSee('worker-b-global@example.com');
    }

    public function test_team_owner_can_reset_password_only_for_own_worker_and_kill_sessions(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_BUSINESS]);
        $owner->syncRoles(['team_owner']);

        $worker = User::factory()->create([
            'role' => User::ROLE_TECH,
            'parent_id' => $owner->id,
            'password' => Hash::make('OldPass123!'),
        ]);
        $worker->syncRoles(['team_worker']);

        DB::table('sessions')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $worker->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'phpunit',
            'payload' => 'test',
            'last_activity' => now()->timestamp,
        ]);

        $response = $this->actingAs($owner)->patch("/settings/users/{$worker->id}/password", [
            'password' => 'NewPass123!',
            'password_confirmation' => 'NewPass123!',
        ]);

        $response->assertRedirect();
        $worker->refresh();
        $this->assertTrue(Hash::check('NewPass123!', $worker->password));
        $this->assertSame(0, DB::table('sessions')->where('user_id', $worker->id)->count());
    }

    public function test_team_owner_cannot_reset_password_for_other_team_worker(): void
    {
        $ownerA = User::factory()->create(['role' => User::ROLE_BUSINESS]);
        $ownerA->syncRoles(['team_owner']);

        $ownerB = User::factory()->create(['role' => User::ROLE_BUSINESS]);
        $ownerB->syncRoles(['team_owner']);

        $foreignWorker = User::factory()->create([
            'role' => User::ROLE_TECH,
            'parent_id' => $ownerB->id,
            'password' => Hash::make('OldPass123!'),
        ]);
        $foreignWorker->syncRoles(['team_worker']);

        $response = $this->actingAs($ownerA)->patch("/settings/users/{$foreignWorker->id}/password", [
            'password' => 'AnotherNewPass123!',
            'password_confirmation' => 'AnotherNewPass123!',
        ]);

        $response->assertStatus(404);
        $foreignWorker->refresh();
        $this->assertTrue(Hash::check('OldPass123!', $foreignWorker->password));
    }

    public function test_super_admin_can_reset_password_globally_for_workers(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $superAdmin->syncRoles(['super_admin']);

        $owner = User::factory()->create(['role' => User::ROLE_BUSINESS]);
        $owner->syncRoles(['team_owner']);

        $worker = User::factory()->create([
            'role' => User::ROLE_TECH,
            'parent_id' => $owner->id,
            'password' => Hash::make('OldPass123!'),
        ]);
        $worker->syncRoles(['team_worker']);

        $response = $this->actingAs($superAdmin)->patch("/settings/users/{$worker->id}/password", [
            'password' => 'GlobalReset123!',
            'password_confirmation' => 'GlobalReset123!',
        ]);

        $response->assertRedirect();
        $worker->refresh();
        $this->assertTrue(Hash::check('GlobalReset123!', $worker->password));
    }
}
