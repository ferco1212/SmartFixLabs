<?php

namespace App\Actions\Repairs;

use App\Models\Brand;
use App\Models\DeviceModel;
use App\Models\Repair;
use App\Models\User;
use App\Services\RepairLogService;
use App\Support\MediaStorage;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class CreateRepairAction
{
    public function __construct(private RepairLogService $logService)
    {
    }

    public function execute(array $data, User $user, int $businessId): Repair
    {
        $brand = Brand::firstOrCreate(['name' => $data['brand_name']]);
        $model = DeviceModel::firstOrCreate([
            'name' => $data['model_name'],
            'brand_id' => $brand->id,
        ]);

        $customer = null;
        if (!empty($data['customer_id'])) {
            $customer = \App\Models\Customer::where('business_id', $businessId)->find($data['customer_id']);
        }
        
        if (!$customer) {
            $customer = \App\Models\Customer::create([
                'business_id' => $businessId,
                'name' => $data['customer_name'],
                'phone' => (isset($data['customer_phone']) && strtolower($data['customer_phone']) !== 'none') ? $data['customer_phone'] : null,
                'email' => (isset($data['customer_email']) && strtolower($data['customer_email']) !== 'none') ? $data['customer_email'] : null,
            ]);
        }

        $repair = $this->createRepairWithRetry($data, $user->id, $businessId, $brand->id, $model->id, $customer->id);

        $this->logService->log(
            $repair,
            'ticket_created',
            'Ticket ingresado en recepcion',
            [
                'ticket_id' => $repair->ticket_id,
            ],
            $data['fault_description'],
            $user->id
        );

        $photoPaths = [];
        $inputPhotos = $data['photos'] ?? [];
        if ($inputPhotos !== []) {
            foreach ($inputPhotos as $index => $photoData) {
                if ($index >= 10) {
                    break;
                }

                $path = MediaStorage::storeBase64Image(
                    (string) $photoData,
                    MediaStorage::ticketPhotosDirectory($businessId, $repair->ticket_id),
                    "ticket-{$index}"
                );

                if (!$path) {
                    continue;
                }

                $photoPaths[] = $path;
            }
        }

        // Save Signature
        $signaturePath = null;
        if (!empty($data['customer_signature_base64'])) {
            $signaturePath = MediaStorage::storeBase64Image(
                $data['customer_signature_base64'],
                MediaStorage::ticketPhotosDirectory($businessId, $repair->ticket_id),
                "signature"
            );
        }

        // Update repair with paths
        $updateData = [];
        if ($photoPaths !== []) {
            $updateData['photos'] = $photoPaths;
        }
        if ($signaturePath) {
            $updateData['customer_signature_path'] = $signaturePath;
        }

        if (!empty($updateData)) {
            $repair->update($updateData);
        }

        if (!empty($data['advance_payment']) && current(array: [(float) $data['advance_payment']]) > 0) {
            $repair->payments()->create([
                'amount' => (float) $data['advance_payment'],
                'payment_method' => 'cash', // Default to cash for initial advance in modal
                'payment_type' => 'advance',
                'notes' => 'Anticipo registrado al ingresar el equipo.',
                'received_by' => $user->id,
            ]);
        }

        return $repair;
    }

    private function createRepairWithRetry(array $data, int $userId, int $businessId, int $brandId, int $modelId, int $customerId): Repair
    {
        $maxAttempts = 5;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                return DB::transaction(function () use ($data, $userId, $businessId, $brandId, $modelId, $customerId) {
                    $hasNoImei = isset($data['no_imei']) && $data['no_imei'];
                    return Repair::create([
                        'ticket_id' => $this->generateTicketId($businessId),
                        'tracking_code' => Repair::generateTrackingCode(),
                        'tracking_enabled_at' => now(),
                        'customer_id' => $customerId,
                        'customer_name' => $data['customer_name'],
                        'customer_phone' => empty($data['customer_phone']) ? 'none' : $data['customer_phone'],
                        'customer_email' => empty($data['customer_email']) ? 'none' : $data['customer_email'],
                        'brand_id' => $brandId,
                        'device_model_id' => $modelId,
                        'imei' => $hasNoImei ? null : ($data['imei'] ?? null),
                        'pattern' => $data['pattern'] ?? null,
                        'fault_description' => $data['fault_description'],
                        'technician_notes' => $hasNoImei ? "Equipo registrado como 'Sin Informacion / Sin IMEI'." : null,
                        'photos' => [],
                        'status' => 'pending',
                        'priority' => $data['priority'] ?? 'normal',
                        'estimated_cost' => $data['estimated_cost'] ?? null,
                        'advance_payment' => $data['advance_payment'] ?? 0,
                        'physical_condition_notes' => $data['physical_condition_notes'] ?? null,
                        'terms_accepted' => $data['terms_accepted'],
                        'is_warranty_claim' => isset($data['is_warranty_claim']) && $data['is_warranty_claim'],
                        'customer_signature_path' => null, // Updated after saving image
                        'created_by' => $userId,
                        'technician_id' => $userId,
                        'business_id' => $businessId,
                    ]);
                });
            } catch (QueryException $e) {
                if ($attempt < $maxAttempts && $this->isDuplicateKeyException($e)) {
                    usleep(100000);
                    continue;
                }

                throw $e;
            }
        }

        throw new \RuntimeException('No se pudo crear el ticket tras varios intentos.');
    }

    private function generateTicketId(int $businessId): string
    {
        $datePrefix = now()->format('Ymd');
        $lastTicket = Repair::query()
            ->where('business_id', $businessId)
            ->where('ticket_id', 'like', "T-$datePrefix-%")
            ->orderByDesc('id')
            ->first();

        $sequence = $lastTicket ? ((int) substr($lastTicket->ticket_id, -4)) + 1 : 1;

        return 'T-' . $datePrefix . '-' . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    private function isDuplicateKeyException(QueryException $e): bool
    {
        $message = strtolower($e->getMessage());

        return str_contains($message, 'duplicate')
            || str_contains($message, 'unique')
            || str_contains($message, 'sqlstate[23000]');
    }
}
