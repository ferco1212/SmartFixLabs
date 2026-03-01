<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportAccessTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;
    protected string $seeder = RbacSeeder::class;

    public function test_team_owner_can_open_business_reports(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_BUSINESS]);
        $owner->syncRoles(['team_owner']);

        $response = $this->actingAs($owner)->get('/reports');

        $response->assertOk();
        $response->assertSee('Global Team');
    }

    public function test_team_worker_sees_personal_report_without_finance_sections(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_BUSINESS]);
        $owner->syncRoles(['team_owner']);

        $worker = User::factory()->create([
            'role' => User::ROLE_TECH,
            'parent_id' => $owner->id,
        ]);
        $worker->syncRoles(['team_worker']);

        $response = $this->actingAs($worker)->get('/reports');

        $response->assertOk();
        $response->assertSee('Mi Rendimiento');
        $response->assertDontSee('Finanzas de Cotizaciones');
    }

    public function test_super_admin_can_open_global_reports_page(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $superAdmin->syncRoles(['super_admin']);

        $response = $this->actingAs($superAdmin)->get('/admin/reports/global');

        $response->assertOk();
    }

    public function test_non_super_admin_cannot_open_global_reports_page(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_BUSINESS]);
        $owner->syncRoles(['team_owner']);

        $response = $this->actingAs($owner)->get('/admin/reports/global');

        $response->assertForbidden();
    }
}
