<?php

namespace App\Services;

use App\Models\Repair;
use Illuminate\Support\Facades\Auth;

class RepairLogService
{
    public function log(
        Repair $repair,
        string $eventType,
        string $summary,
        array $metadata = [],
        ?string $details = null,
        ?int $actorId = null
    ): void {
        try {
            $repair->activityLogs()->create([
                'business_id' => (int) $repair->business_id,
                'actor_user_id' => $actorId ?? Auth::id(),
                'event_type' => $eventType,
                'summary' => $summary,
                'details' => $details,
                'metadata' => $metadata,
            ]);
        } catch (\Throwable) {
            // Audit trail must not block operational updates.
        }
    }
}
