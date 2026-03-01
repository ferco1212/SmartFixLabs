<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\DeviceModel;
use App\Models\Repair;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ScheduledUserGracePeriodTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;
    protected string $seeder = RbacSeeder::class;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    protected function tearDown(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        parent::tearDown();
    }

    public function test_scheduled_user_can_access_read_routes_during_grace_period(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_BUSINESS,
            'status' => 'active',
            'scheduled_for_deletion_at' => now()->addDays(7),
        ]);

        $response = $this->actingAs($user)->get('/settings');

        $response->assertOk();
    }

    public function test_grace_banner_is_visible_for_scheduled_user(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_BUSINESS,
            'status' => 'active',
            'scheduled_for_deletion_at' => now()->addDays(7),
        ]);

        $response = $this->actingAs($user)->get('/settings');

        $response->assertOk();
        $response->assertSeeText('Modo solo lectura activo.');
        $response->assertSeeText('Eliminacion programada:');
        $response->assertSeeText('Dias restantes:');
    }

    public function test_grace_banner_is_hidden_for_regular_user(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_BUSINESS,
            'status' => 'active',
            'scheduled_for_deletion_at' => null,
        ]);

        $response = $this->actingAs($user)->get('/settings');

        $response->assertOk();
        $response->assertDontSeeText('Modo solo lectura activo.');
    }

    public function test_scheduled_user_cannot_write_during_grace_period(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_BUSINESS,
            'status' => 'active',
            'scheduled_for_deletion_at' => now()->addDays(7),
        ]);

        $response = $this->actingAs($user)
            ->from('/settings')
            ->patch('/settings/profile', [
                'name' => 'Nuevo Nombre',
                'email' => 'nuevo@example.com',
            ]);

        $response->assertRedirect('/settings');
        $response->assertSessionHas('error');
    }

    public function test_scheduled_user_can_logout_during_grace_period(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_BUSINESS,
            'status' => 'active',
            'scheduled_for_deletion_at' => now()->addDays(7),
        ]);

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    #[RunInSeparateProcess]
    public function test_prune_command_deletes_due_member_and_reassigns_required_records(): void
    {
        $owner = User::factory()->create([
            'role' => User::ROLE_BUSINESS,
            'status' => 'active',
        ]);

        $member = User::factory()->create([
            'role' => User::ROLE_TECH,
            'status' => 'active',
            'parent_id' => $owner->id,
            'scheduled_for_deletion_at' => now()->subMinute(),
        ]);

        DB::table('sessions')->insert([
            'id' => 'sess-' . $member->id,
            'user_id' => $member->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'phpunit',
            'payload' => 'payload',
            'last_activity' => now()->timestamp,
        ]);

        $brand = Brand::create(['name' => 'Brand-GRACE']);
        $model = DeviceModel::create([
            'name' => 'Model-GRACE',
            'brand_id' => $brand->id,
        ]);

        $repair = Repair::create([
            'ticket_id' => 'T-' . now()->format('Ymd') . '-9001',
            'customer_name' => 'Cliente Test',
            'fault_description' => 'Falla Test',
            'brand_id' => $brand->id,
            'device_model_id' => $model->id,
            'status' => 'pending',
            'created_by' => $member->id,
            'business_id' => $owner->id,
        ]);

        $this->artisan('users:prune-scheduled')
            ->assertExitCode(0);

        $this->assertDatabaseMissing('users', ['id' => $member->id]);
        $this->assertDatabaseMissing('sessions', ['id' => 'sess-' . $member->id]);
        $this->assertDatabaseHas('repairs', [
            'id' => $repair->id,
            'created_by' => $owner->id,
        ]);
    }
}
