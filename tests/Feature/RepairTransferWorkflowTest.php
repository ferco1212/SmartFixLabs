<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\DeviceModel;
use App\Models\Repair;
use App\Models\RepairTransferRequest;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RepairTransferWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;
    protected string $seeder = RbacSeeder::class;

    public function test_worker_can_open_team_repairs_route_with_team_scope(): void
    {
        [$ownerA, $workerA] = $this->createTeamWithWorkers('TEAM-A', 1);
        [$ownerB, $workerB] = $this->createTeamWithWorkers('TEAM-B', 1);

        $repairA = $this->createRepair($ownerA, $workerA, 'T-20260224-TA01');
        $repairB = $this->createRepair($ownerB, $workerB, 'T-20260224-TB01');

        $response = $this->actingAs($workerA)->get('/repairs/team');

        $response->assertOk();
        $response->assertViewHas('repairs', function ($repairs) use ($repairA, $repairB): bool {
            $ids = $repairs->pluck('id')->all();

            return in_array($repairA->id, $ids, true) && !in_array($repairB->id, $ids, true);
        });
    }

    public function test_worker_mine_route_only_shows_assigned_repairs(): void
    {
        [$ownerA, $workerA, $workerB] = $this->createTeamWithWorkers('A');
        [$ownerB, $workerC] = $this->createTeamWithWorkers('B', 1);

        $repairA = $this->createRepair($ownerA, $workerA, 'T-20260224-1101');
        $this->createRepair($ownerA, $workerB, 'T-20260224-1102');
        $this->createRepair($ownerB, $workerC, 'T-20260224-2101');

        $response = $this->actingAs($workerA)->get('/repairs/my');

        $response->assertOk();
        $response->assertViewHas('repairs', function ($repairs) use ($repairA): bool {
            return $repairs->count() === 1 && (int) $repairs->first()->id === (int) $repairA->id;
        });
    }

    public function test_owner_approval_stays_pending_until_current_active_technician_approves(): void
    {
        [$owner, $fromTech, $toTech] = $this->createTeamWithWorkers('C');
        $repair = $this->createRepair($owner, $fromTech, 'T-20260224-3101');

        $transfer = RepairTransferRequest::create([
            'repair_id' => $repair->id,
            'business_id' => $owner->id,
            'requester_id' => $fromTech->id,
            'from_user_id' => $fromTech->id,
            'to_user_id' => $toTech->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($owner)
            ->post("/repairs/transfers/{$transfer->id}/decide", [
                'decision' => 'approved',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('repair_transfer_requests', [
            'id' => $transfer->id,
            'status' => 'pending',
            'owner_approved_by' => $owner->id,
            'from_approved_by' => null,
        ]);
        $this->assertDatabaseHas('repairs', [
            'id' => $repair->id,
            'technician_id' => $fromTech->id,
        ]);

        $response = $this->actingAs($fromTech)
            ->post("/repairs/transfers/{$transfer->id}/decide", [
                'decision' => 'approved',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('repairs', [
            'id' => $repair->id,
            'technician_id' => $toTech->id,
        ]);
        $this->assertDatabaseHas('repair_transfer_requests', [
            'id' => $transfer->id,
            'status' => 'approved',
            'decided_by' => $fromTech->id,
        ]);
    }

    public function test_owner_can_finalize_transfer_when_current_technician_is_inactive(): void
    {
        [$owner, $fromTech, $toTech] = $this->createTeamWithWorkers('C2');
        $fromTech->forceFill(['status' => 'suspended'])->save();
        $repair = $this->createRepair($owner, $fromTech, 'T-20260224-3102');

        $transfer = RepairTransferRequest::create([
            'repair_id' => $repair->id,
            'business_id' => $owner->id,
            'requester_id' => $toTech->id,
            'from_user_id' => $fromTech->id,
            'to_user_id' => $toTech->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($owner)
            ->post("/repairs/transfers/{$transfer->id}/decide", [
                'decision' => 'approved',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('repairs', [
            'id' => $repair->id,
            'technician_id' => $toTech->id,
        ]);
        $this->assertDatabaseHas('repair_transfer_requests', [
            'id' => $transfer->id,
            'status' => 'approved',
            'owner_approved_by' => $owner->id,
        ]);
    }

    public function test_owner_cannot_approve_transfer_to_inactive_target(): void
    {
        [$owner, $fromTech, $toTech] = $this->createTeamWithWorkers('D');
        $toTech->forceFill(['status' => 'suspended'])->save();
        $repair = $this->createRepair($owner, $fromTech, 'T-20260224-4101');

        $transfer = RepairTransferRequest::create([
            'repair_id' => $repair->id,
            'business_id' => $owner->id,
            'requester_id' => $fromTech->id,
            'from_user_id' => $fromTech->id,
            'to_user_id' => $toTech->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($owner)
            ->from('/repairs/team')
            ->post("/repairs/transfers/{$transfer->id}/decide", [
                'decision' => 'approved',
            ]);

        $response->assertRedirect('/repairs/team');
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('repair_transfer_requests', [
            'id' => $transfer->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('repairs', [
            'id' => $repair->id,
            'technician_id' => $fromTech->id,
        ]);
    }

    public function test_assigned_technician_records_partial_approval_when_owner_inactive(): void
    {
        [$owner, $fromTech, $toTech] = $this->createTeamWithWorkers('E');
        $owner->forceFill(['status' => 'suspended'])->save();
        $repair = $this->createRepair($owner, $fromTech, 'T-20260224-5101');

        $transfer = RepairTransferRequest::create([
            'repair_id' => $repair->id,
            'business_id' => $owner->id,
            'requester_id' => $fromTech->id,
            'from_user_id' => $fromTech->id,
            'to_user_id' => $toTech->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($fromTech)
            ->post("/repairs/transfers/{$transfer->id}/decide", [
                'decision' => 'approved',
                'decision_note' => 'Aprobacion temporal',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('repair_transfer_requests', [
            'id' => $transfer->id,
            'status' => 'pending',
            'from_approved_by' => $fromTech->id,
            'to_approved_by' => null,
        ]);
    }

    public function test_assigned_technician_can_decide_when_owner_active_but_keeps_pending_until_counterpart(): void
    {
        [$owner, $fromTech, $toTech] = $this->createTeamWithWorkers('F');
        $repair = $this->createRepair($owner, $fromTech, 'T-20260224-6101');

        $transfer = RepairTransferRequest::create([
            'repair_id' => $repair->id,
            'business_id' => $owner->id,
            'requester_id' => $fromTech->id,
            'from_user_id' => $fromTech->id,
            'to_user_id' => $toTech->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($fromTech)
            ->post("/repairs/transfers/{$transfer->id}/decide", [
                'decision' => 'approved',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('repair_transfer_requests', [
            'id' => $transfer->id,
            'status' => 'pending',
            'from_approved_by' => $fromTech->id,
            'to_approved_by' => null,
            'owner_approved_by' => null,
        ]);
    }

    /**
     * @return array<int, User>
     */
    private function createTeamWithWorkers(string $suffix, int $workerCount = 2): array
    {
        $owner = User::factory()->create([
            'name' => 'Owner-' . $suffix,
            'email' => "owner-{$suffix}@example.com",
            'role' => User::ROLE_BUSINESS,
            'status' => 'active',
        ]);

        $workers = [];
        for ($index = 1; $index <= $workerCount; $index++) {
            $workers[] = User::factory()->create([
                'name' => "Tech-{$suffix}-{$index}",
                'email' => "tech-{$suffix}-{$index}@example.com",
                'role' => User::ROLE_TECH,
                'status' => 'active',
                'parent_id' => $owner->id,
            ]);
        }

        return array_merge([$owner], $workers);
    }

    private function createRepair(User $owner, User $technician, string $ticketId): Repair
    {
        $brand = Brand::create(['name' => 'Brand-' . $ticketId]);
        $model = DeviceModel::create([
            'name' => 'Model-' . $ticketId,
            'brand_id' => $brand->id,
        ]);

        return Repair::create([
            'ticket_id' => $ticketId,
            'customer_name' => 'Cliente ' . $ticketId,
            'fault_description' => 'Falla ' . $ticketId,
            'brand_id' => $brand->id,
            'device_model_id' => $model->id,
            'status' => 'pending',
            'created_by' => $owner->id,
            'business_id' => $owner->id,
            'technician_id' => $technician->id,
        ]);
    }
}
