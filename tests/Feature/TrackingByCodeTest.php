<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\DeviceModel;
use App\Models\Repair;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrackingByCodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_normalizes_compact_tracking_code(): void
    {
        $this->createRepair('SF-AB12-CD34', '987654321');

        $response = $this->post('/track', [
            'tracking_code' => 'sfab12cd34',
        ]);

        $response->assertRedirect('/track/SF-AB12-CD34');
    }

    public function test_show_displays_status_directly_when_phone_is_missing(): void
    {
        $this->createRepair('SF-EF56-GH78', 'none');

        $response = $this->get('/track/SF-EF56-GH78');

        $response->assertOk();
        $response->assertViewIs('tracking.show');
        $response->assertViewHas('repair', fn (Repair $repair) => $repair->tracking_code === 'SF-EF56-GH78');
    }

    public function test_verify_rejects_invalid_phone_last4(): void
    {
        $this->createRepair('SF-ZX90-QW12', '987654321');

        $response = $this->from('/track/SF-ZX90-QW12')->post('/track/SF-ZX90-QW12/verify', [
            'phone_last4' => '1111',
        ]);

        $response->assertRedirect('/track/SF-ZX90-QW12');
        $response->assertSessionHasErrors('phone_last4');
    }

    public function test_verify_shows_status_when_phone_last4_matches(): void
    {
        $this->createRepair('SF-MN34-OP56', '987654321');

        $response = $this->post('/track/SF-MN34-OP56/verify', [
            'phone_last4' => '4321',
        ]);

        $response->assertOk();
        $response->assertViewIs('tracking.show');
        $response->assertViewHas('repair', fn (Repair $repair) => $repair->tracking_code === 'SF-MN34-OP56');
    }

    private function createRepair(string $trackingCode, string $customerPhone): Repair
    {
        $owner = User::factory()->create(['role' => User::ROLE_BUSINESS]);
        $brand = Brand::create(['name' => 'Brand-' . uniqid()]);
        $model = DeviceModel::create([
            'name' => 'Model-' . uniqid(),
            'brand_id' => $brand->id,
        ]);

        return Repair::create([
            'ticket_id' => 'T-' . now()->format('Ymd') . '-' . strtoupper(substr(str_replace('.', '', uniqid('', true)), -4)),
            'tracking_code' => $trackingCode,
            'tracking_enabled_at' => now(),
            'customer_name' => 'Cliente Test',
            'customer_phone' => $customerPhone,
            'customer_email' => 'cliente@test.com',
            'brand_id' => $brand->id,
            'device_model_id' => $model->id,
            'fault_description' => 'Falla de prueba',
            'status' => 'pending',
            'priority' => 'normal',
            'created_by' => $owner->id,
            'business_id' => $owner->id,
        ]);
    }
}
