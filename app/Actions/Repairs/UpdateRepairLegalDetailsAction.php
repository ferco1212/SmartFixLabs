<?php

namespace App\Actions\Repairs;

use App\Models\Repair;
use App\Models\RepairActivityLog;
use Illuminate\Support\Facades\DB;
use App\Support\MediaStorage;

class UpdateRepairLegalDetailsAction
{
    /**
     * @param Repair $repair The repair to update
     * @param array $validatedData Validated request data (fault_description, physical_condition_notes, etc)
     * @param int $modifierUserId ID of the user modifying the ticket
     * @return Repair
     */
    public function execute(Repair $repair, array $validatedData, int $modifierUserId): Repair
    {
        return DB::transaction(function () use ($repair, $validatedData, $modifierUserId) {
            
            // Build differences array for Audit Trail
            $changes = [];
            
            // 1. Text attributes comparison
            $textAttributes = ['fault_description', 'physical_condition_notes', 'estimated_cost'];
            foreach ($textAttributes as $attr) {
                if (isset($validatedData[$attr]) && $repair->$attr !== $validatedData[$attr]) {
                    $changes[$attr] = [
                        'old' => $repair->$attr,
                        'new' => $validatedData[$attr],
                    ];
                    $repair->$attr = $validatedData[$attr];
                }
            }

            // 2. Photos modification
            $currentPhotos = is_array($repair->photos) ? $repair->photos : [];
            $newPhotosList = $currentPhotos;
            $photosChanged = false;

            // 2a. Remove photos
            if (!empty($validatedData['removed_photos'])) {
                foreach ($validatedData['removed_photos'] as $photoToRemove) {
                    if (($key = array_search($photoToRemove, $newPhotosList)) !== false) {
                        MediaStorage::delete($photoToRemove);
                        unset($newPhotosList[$key]);
                        $photosChanged = true;
                    }
                }
                $newPhotosList = array_values($newPhotosList); 
            }

            // 2b. Add new photos
            if (!empty($validatedData['new_photos']) && is_array($validatedData['new_photos'])) {
                $maxTotalPhotos = 10;
                $availableSlots = $maxTotalPhotos - count($newPhotosList);
                
                $uploadedCount = 0;
                foreach ($validatedData['new_photos'] as $photoFile) {
                    if ($uploadedCount >= $availableSlots) {
                        break; 
                    }
                    $path = MediaStorage::storeUploadedFile($photoFile, MediaStorage::ticketPhotosDirectory($repair->business_id, $repair->ticket_id));
                     if ($path) {
                        $newPhotosList[] = $path;
                        $uploadedCount++;
                        $photosChanged = true;
                     }
                }
            }

            if ($photosChanged) {
                $changes['photos'] = [
                    'old' => count($currentPhotos) . ' foto(s)',
                    'new' => count($newPhotosList) . ' foto(s)'
                ];
                $repair->photos = $newPhotosList;
            }

            // 3. Signature & Terms
            if (isset($validatedData['customer_signature_data']) && !empty($validatedData['customer_signature_data'])) {
                $signatureData = $validatedData['customer_signature_data'];
                // Basic validation for base64
                if (preg_match('/^data:image\/(\w+);base64,/', $signatureData)) {
                    // Remove old signature if exists
                    if ($repair->customer_signature_path) {
                         MediaStorage::delete($repair->customer_signature_path);
                    }
                    
                    $uid = uniqid();
                    $filename = "repairs/{$repair->ticket_id}/signature_{$uid}.png";
                    
                    if (MediaStorage::storeBase64($signatureData, $filename)) {
                        $changes['customer_signature'] = ['old' => 'Firma original', 'new' => 'Firma actualizada'];
                        $repair->customer_signature_path = $filename;
                        $repair->terms_accepted = true;
                    }
                }
            } else if (isset($validatedData['terms_accepted']) && $validatedData['terms_accepted']) {
                  if (!$repair->terms_accepted) {
                       $changes['terms_accepted'] = ['old' => false, 'new' => true];
                       $repair->terms_accepted = true;
                  }
            }

            // Save if there were any changes
            if (!empty($changes)) {
                $repair->save();

                // Create Audit Trail explicitly for Legal Data modification
                RepairActivityLog::create([
                    'repair_id' => $repair->id,
                    'business_id' => $repair->business_id,
                    'actor_user_id' => $modifierUserId,
                    'event_type' => 'legal_data_ammended',
                    'summary' => 'Detalles de ingreso modificados (Auditoria Legal)',
                    'details' => json_encode($changes),
                    'created_at' => now(),
                ]);
            }

            return $repair;
        });
    }
}
