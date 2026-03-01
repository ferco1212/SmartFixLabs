<?php

namespace App\Actions\Repairs;

use App\Models\Repair;
use App\Models\User;
use App\Services\RepairLogService;
use Illuminate\Support\Facades\DB;

class UpdateRepairStatusAction
{
    public function __construct(private RepairLogService $logService)
    {
    }

    public function execute(Repair $repair, string $newStatus, ?string $notes = null, ?User $actor = null): bool
    {
        $actorId = $actor ? $actor->id : null;
        $previousStatus = (string) $repair->status;
        
        $updatedRepair = DB::transaction(function () use ($repair, $newStatus, $notes) {
            $lockedRepair = Repair::where('id', $repair->id)
                ->lockForUpdate()
                ->first();

            if (!$lockedRepair) {
                return null;
            }

            $lockedRepair->status = $newStatus;
            if ($notes !== null) {
                $lockedRepair->technician_notes = $notes;
            }
            $lockedRepair->save();

            return $lockedRepair;
        });

        if (!$updatedRepair) {
            return false;
        }

        // update the passed model instance too
        $repair->status = $updatedRepair->status;
        if ($notes !== null) {
            $repair->technician_notes = $updatedRepair->technician_notes;
        }

        if ($previousStatus !== $newStatus) {
            $this->logService->log(
                $repair,
                'status_changed',
                'Estado actualizado',
                [
                    'from_status' => $previousStatus,
                    'to_status' => $newStatus,
                ],
                null,
                $actorId
            );
        }

        return true;
    }
}
