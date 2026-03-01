<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsProfileOwnershipTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;
    protected string $seeder = RbacSeeder::class;

    public function test_team_worker_cannot_update_public_store_branding_fields(): void
    {
        $owner = User::factory()->create([
            'role' => User::ROLE_BUSINESS,
            'license_type' => 'team_biz',
            'status' => 'active',
        ]);

        $worker = User::factory()->create([
            'role' => User::ROLE_TECH,
            'license_type' => 'team_member',
            'status' => 'active',
            'parent_id' => $owner->id,
            'store_display_name' => null,
            'facebook_url' => null,
            'dashboard_accent_color' => null,
        ]);

        $response = $this->actingAs($worker)->patch('/settings/profile', [
            'name' => 'Worker Updated',
            'email' => $worker->email,
            'store_display_name' => 'No permitido',
            'facebook_url' => 'https://facebook.com/no-permitido',
            'dashboard_accent_color' => '#112233',
            'enable_public_store' => '1',
            'store_slug' => 'no-permitido',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $worker->refresh();
        $this->assertSame('Worker Updated', $worker->name);
        $this->assertNull($worker->store_display_name);
        $this->assertNull($worker->facebook_url);
        $this->assertNull($worker->dashboard_accent_color);
        $this->assertNull($worker->store_slug);
    }

    public function test_team_owner_can_update_public_store_branding_fields(): void
    {
        $owner = User::factory()->create([
            'role' => User::ROLE_BUSINESS,
            'license_type' => 'team_biz',
            'status' => 'active',
            'store_display_name' => null,
            'facebook_url' => null,
            'dashboard_accent_color' => null,
            'store_slug' => null,
        ]);

        $response = $this->actingAs($owner)->patch('/settings/profile', [
            'name' => 'Owner Updated',
            'email' => $owner->email,
            'store_display_name' => 'Taller Central',
            'facebook_url' => 'https://facebook.com/tallercentral',
            'dashboard_accent_color' => '#224466',
            'enable_public_store' => '1',
            'store_slug' => 'taller-central',
            'is_public_profile' => '1',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $owner->refresh();
        $this->assertSame('Owner Updated', $owner->name);
        $this->assertSame('Taller Central', $owner->store_display_name);
        $this->assertSame('https://facebook.com/tallercentral', $owner->facebook_url);
        $this->assertSame('#224466', strtolower((string) $owner->dashboard_accent_color));
        $this->assertSame('taller-central', $owner->store_slug);
        $this->assertTrue((bool) $owner->is_public_profile);
    }
}

