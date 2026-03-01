<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\DeviceModel;
use App\Models\Repair;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityTenantTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;
    protected string $seeder = RbacSeeder::class;

    public function test_dashboard_requires_authentication(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect('/login');
    }

    public function test_repairs_index_only_shows_current_business_data(): void
    {
        $ownerA = User::factory()->create(['role' => 'talle']);
        $ownerB = User::factory()->create(['role' => 'talle']);

        $brand = Brand::create(['name' => 'BrandX']);
        $model = DeviceModel::create(['name' => 'ModelX', 'brand_id' => $brand->id]);

        Repair::create([
            'ticket_id' => 'T-20260212-0001',
            'customer_name' => 'Cliente A',
            'fault_description' => 'Pantalla rota',
            'brand_id' => $brand->id,
            'device_model_id' => $model->id,
            'status' => 'pending',
            'created_by' => $ownerA->id,
            'business_id' => $ownerA->id,
        ]);

        Repair::create([
            'ticket_id' => 'T-20260212-0002',
            'customer_name' => 'Cliente B',
            'fault_description' => 'Bateria',
            'brand_id' => $brand->id,
            'device_model_id' => $model->id,
            'status' => 'pending',
            'created_by' => $ownerB->id,
            'business_id' => $ownerB->id,
        ]);

        $response = $this->actingAs($ownerA)->get('/repairs');

        $response->assertOk();
        $response->assertViewHas('repairs', function ($repairs) {
            return $repairs->count() === 1
                && $repairs->first()->ticket_id === 'T-20260212-0001';
        });
    }

    public function test_repair_update_rejects_invalid_status(): void
    {
        $owner = User::factory()->create(['role' => 'talle']);
        $brand = Brand::create(['name' => 'BrandY']);
        $model = DeviceModel::create(['name' => 'ModelY', 'brand_id' => $brand->id]);

        Repair::create([
            'ticket_id' => 'T-20260212-0003',
            'customer_name' => 'Cliente C',
            'fault_description' => 'No enciende',
            'brand_id' => $brand->id,
            'device_model_id' => $model->id,
            'status' => 'pending',
            'created_by' => $owner->id,
            'business_id' => $owner->id,
        ]);

        $response = $this->actingAs($owner)->post('/repairs/update', [
            'ticket_id' => 'T-20260212-0003',
            'status' => 'not_valid',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('status');
    }

    public function test_admin_licenses_forbidden_for_non_super_admin(): void
    {
        $user = User::factory()->create(['role' => 'tech']);

        $response = $this->actingAs($user)->get('/admin/licenses');

        $response->assertForbidden();
    }

    public function test_logout_get_route_is_not_available(): void
    {
        $response = $this->get('/logout');

        $response->assertStatus(405);
    }

    public function test_settings_users_forbidden_for_technician(): void
    {
        $tech = User::factory()->create(['role' => 'tech']);

        $response = $this->actingAs($tech)->get('/settings/users');

        $response->assertForbidden();
    }
}
