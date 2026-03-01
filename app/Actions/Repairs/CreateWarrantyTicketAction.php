<?php

namespace App\Actions\Repairs;

use App\Models\Repair;
use Illuminate\Support\Facades\DB;
use App\Models\RepairActivityLog;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

class CreateWarrantyTicketAction
{
    /**
     * @param Repair $sourceRepair The completed repair that is being returned for warranty
     * @param int $businessId The business tenant ID
     * @param int $creatorUserId The user ID creating the warranty
     * @param callable $generateTicketIdCallback Callback to generate the unique ticket ID
     * @return Repair
     */
    public function execute(Repair $sourceRepair, int $businessId, int $creatorUserId, callable $generateTicketIdCallback): Repair
    {
        $maxAttempts = 5;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                return DB::transaction(function () use ($sourceRepair, $businessId, $creatorUserId, $generateTicketIdCallback) {
                    $source = Repair::query()
                        ->whereKey($sourceRepair->id)
                        ->where('business_id', $businessId)
                        ->lockForUpdate()
                        ->first();

                    if (!$source || $source->status !== 'delivered' || $source->is_warranty_claim) {
                        throw new \Exception('Invalid source repair for warranty claim.');
                    }

                    $clonedRepair = $source->replicate([
                        'status',
                        'technician_notes',
                        'photos',
                        'customer_signature_path',
                        'terms_accepted',
                        'completed_at',
                        'delivered_at',
                    ]);

                    $clonedRepair->ticket_id = $generateTicketIdCallback();
                    $clonedRepair->tracking_code = Repair::generateTrackingCode();
                    $clonedRepair->tracking_enabled_at = now();
                    $clonedRepair->status = 'pending';
                    $clonedRepair->fault_description = 'RECLAMO DE GARANTIA: ' . $source->fault_description;
                    $clonedRepair->is_warranty_claim = true;
                    $clonedRepair->parent_repair_id = $source->id;
                    $clonedRepair->estimated_cost = 0;
                    $clonedRepair->advance_payment = 0;
                    $clonedRepair->created_by = $creatorUserId;
                    $clonedRepair->save();

                    RepairActivityLog::create([
                        'repair_id' => $clonedRepair->id,
                        'business_id' => $businessId,
                        'actor_user_id' => $creatorUserId,
                        'event_type' => 'warranty_created',
                        'summary' => 'Ticket de garantia generado',
                        'details' => json_encode(['parent_repair_id' => $source->id]),
                        'created_at' => now(),
                    ]);

                    return $clonedRepair;
                });
            } catch (QueryException $e) {
                if ($attempt < $maxAttempts && $e->getCode() === '23000') { // 23000 usually indicates unique constraint violation
                    usleep(100000);
                    continue;
                }
                throw $e;
            }
        }

        throw new \RuntimeException('No se pudo generar el ticket de garantia tras ' . $maxAttempts . ' intentos.');
    }
}
