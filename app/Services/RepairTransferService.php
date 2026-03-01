<?php

namespace App\Services;

use App\Models\Repair;
use App\Models\RepairTransferRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Exception;

class RepairTransferService
{
    public function __construct(private RepairLogService $logService)
    {
    }

    public function teamUsersQuery(int $businessId): Builder
    {
        return User::query()
            ->where(function (Builder $query) use ($businessId): void {
                $query->where('id', $businessId)
                    ->orWhere('parent_id', $businessId);
            });
    }

    public function getBusinessIdFromUser(User $user): int
    {
        return (int) ($user->parent_id ?: $user->id);
    }

    public function canUserApproveTransfers(User $user, int $businessId): bool
    {
        if ($this->getBusinessIdFromUser($user) !== $businessId) {
            return false;
        }

        if ($user->canManageTeamRepairs()) {
            return true;
        }

        return $user->isActiveAccount() && $user->isOperationalTechnician();
    }

    public function canUserDecideTransfer(User $user, RepairTransferRequest $transferRequest): bool
    {
        if ((int) $transferRequest->business_id !== $this->getBusinessIdFromUser($user)) {
            return false;
        }

        if (!$user->isActiveAccount()) {
            return false;
        }

        if ($user->canManageTeamRepairs()) {
            return true;
        }

        if (!$user->isOperationalTechnician()) {
            return false;
        }

        return (int) ($transferRequest->from_user_id ?? 0) === (int) $user->id
            || (int) ($transferRequest->to_user_id ?? 0) === (int) $user->id;
    }

    /**
     * @return array<int, string>
     */
    public function resolvePendingTransferApprovalLabels(RepairTransferRequest $transferRequest, int $businessId): array
    {
        if ($transferRequest->status !== 'pending') {
            return [];
        }

        $labels = [];
        $ownerCanOverrideTarget = $transferRequest->owner_approved_at !== null;

        $fromUser = null;
        if ($transferRequest->from_user_id !== null) {
            $fromUser = $this->teamUsersQuery($businessId)->where('id', $transferRequest->from_user_id)->first();
        }

        $toUser = $this->teamUsersQuery($businessId)->where('id', $transferRequest->to_user_id)->first();
        $requiresFromApproval = $fromUser !== null && $fromUser->isActiveAccount();
        $requiresToApproval = $toUser !== null && $toUser->isActiveAccount();

        if ($requiresFromApproval && $transferRequest->from_approved_at === null) {
            $labels[] = 'tecnico actual';
        }

        if ($requiresToApproval && !$ownerCanOverrideTarget && $transferRequest->to_approved_at === null) {
            $labels[] = 'tecnico destino';
        }

        return $labels;
    }

    public function requestTransfer(Repair $repair, User $requester, int $toUserId, ?string $reason): void
    {
        $businessId = $this->getBusinessIdFromUser($requester);

        if ($requester->canManageTeamRepairs()) {
            throw new Exception('Los owners pueden reasignar tecnicos directamente desde el ticket.');
        }

        if ($toUserId === (int) $requester->id) {
            throw new Exception('No puedes transferirte un ticket a ti mismo.');
        }

        if ((int) ($repair->technician_id ?? 0) === $toUserId) {
            throw new Exception('El ticket ya esta asignado a ese tecnico.');
        }

        $targetUser = $this->teamUsersQuery($businessId)
            ->where('id', $toUserId)
            ->first();

        if (!$targetUser) {
            throw new Exception('El tecnico destino no pertenece al equipo.');
        }

        if (!$targetUser->isOperationalTechnician()) {
            throw new Exception('Solo se puede transferir a tecnicos operativos.');
        }

        if (!$targetUser->isActiveAccount()) {
            throw new Exception('El tecnico destino esta inactivo. Debe elegir uno activo.');
        }

        $hasPendingRequest = RepairTransferRequest::query()
            ->where('repair_id', $repair->id)
            ->where('status', 'pending')
            ->exists();

        if ($hasPendingRequest) {
            throw new Exception('Ya existe una solicitud de transferencia pendiente para este ticket.');
        }

        RepairTransferRequest::create([
            'repair_id' => $repair->id,
            'business_id' => $businessId,
            'requester_id' => $requester->id,
            'from_user_id' => $repair->technician_id ?: $requester->id,
            'to_user_id' => $toUserId,
            'status' => 'pending',
            'reason' => $reason,
        ]);

        $this->logService->log(
            $repair,
            'transfer_requested',
            'Solicitud de transferencia creada',
            [
                'requester_user_id' => (int) $requester->id,
                'from_user_id' => (int) ($repair->technician_id ?: $requester->id),
                'to_user_id' => $toUserId,
            ],
            $reason,
            $requester->id
        );
    }

    public function decideTransfer(RepairTransferRequest $transferRequest, User $decider, string $decision, ?string $note, int $businessId): array
    {
        if ($transferRequest->status !== 'pending') {
            throw new Exception('La solicitud ya fue procesada.');
        }

        if ($decision === 'approved') {
            $targetUser = $this->teamUsersQuery($businessId)
                ->where('id', $transferRequest->to_user_id)
                ->first();

            if (!$targetUser || !$targetUser->isOperationalTechnician()) {
                throw new Exception('El tecnico destino no es valido para reasignacion.');
            }

            if (!$targetUser->isActiveAccount()) {
                throw new Exception('El tecnico destino esta inactivo. Seleccione uno activo.');
            }
        }

        $isOwnerApprover = $decider->canManageTeamRepairs();
        $isFromApprover = (int) ($transferRequest->from_user_id ?? 0) === (int) $decider->id;
        $isToApprover = (int) ($transferRequest->to_user_id ?? 0) === (int) $decider->id;
        $approvalMode = $isOwnerApprover ? 'owner' : ($isFromApprover ? 'tecnico_origen' : 'tecnico_destino');
        $decisionNote = trim((string) $note);
        $taggedDecisionNote = $decisionNote === ''
            ? 'Aprobacion por ' . $approvalMode . '.'
            : '[' . $approvalMode . '] ' . $decisionNote;

        $finalized = false;
        $resultStatus = 'pending';

        DB::transaction(function () use (
            $transferRequest,
            $decision,
            $decider,
            $businessId,
            $isOwnerApprover,
            $isFromApprover,
            $isToApprover,
            $taggedDecisionNote,
            &$finalized,
            &$resultStatus
        ): void {
            $lockedTransfer = RepairTransferRequest::query()
                ->whereKey($transferRequest->id)
                ->lockForUpdate()
                ->first();

            if (!$lockedTransfer || $lockedTransfer->status !== 'pending') {
                return;
            }

            $repair = Repair::query()
                ->whereKey($lockedTransfer->repair_id)
                ->where('business_id', $businessId)
                ->lockForUpdate()
                ->first();

            if (!$repair) {
                return;
            }

            if ($decision === 'rejected') {
                $lockedTransfer->forceFill([
                    'status' => 'rejected',
                    'decided_by' => $decider->id,
                    'decided_at' => now(),
                    'decision_note' => $taggedDecisionNote,
                ])->save();

                $this->logService->log(
                    $repair,
                    'transfer_rejected',
                    'Solicitud de transferencia rechazada',
                    [
                        'transfer_request_id' => (int) $lockedTransfer->id,
                        'rejected_by_user_id' => (int) $decider->id,
                    ],
                    $taggedDecisionNote,
                    $decider->id
                );

                $resultStatus = 'rejected';
                return;
            }

            $payload = [
                'decision_note' => $taggedDecisionNote,
            ];

            if ($isOwnerApprover) {
                $payload['owner_approved_at'] = now();
                $payload['owner_approved_by'] = $decider->id;
            }

            if ($isFromApprover) {
                $payload['from_approved_at'] = now();
                $payload['from_approved_by'] = $decider->id;
            }

            if ($isToApprover) {
                $payload['to_approved_at'] = now();
                $payload['to_approved_by'] = $decider->id;
            }

            $lockedTransfer->forceFill($payload)->save();

            $fromUser = null;
            if ($lockedTransfer->from_user_id !== null) {
                $fromUser = $this->teamUsersQuery($businessId)->where('id', $lockedTransfer->from_user_id)->first();
            }
            $toUser = $this->teamUsersQuery($businessId)->where('id', $lockedTransfer->to_user_id)->first();

            $requiresFromApproval = $fromUser !== null && $fromUser->isActiveAccount();
            $requiresToApproval = $toUser !== null && $toUser->isActiveAccount();

            $hasFromApproval = !$requiresFromApproval
                || $lockedTransfer->from_approved_at !== null;
            $hasToApproval = !$requiresToApproval
                || $lockedTransfer->to_approved_at !== null
                || $lockedTransfer->owner_approved_at !== null;

            if ($hasFromApproval && $hasToApproval) {
                $repair->technician_id = $lockedTransfer->to_user_id;
                $repair->save();

                $lockedTransfer->forceFill([
                    'status' => 'approved',
                    'decided_by' => $decider->id,
                    'decided_at' => now(),
                ])->save();

                $this->logService->log(
                    $repair,
                    'transfer_approved',
                    'Transferencia aprobada y aplicada',
                    [
                        'transfer_request_id' => (int) $lockedTransfer->id,
                        'approved_by_user_id' => (int) $decider->id,
                        'to_user_id' => (int) $lockedTransfer->to_user_id,
                    ],
                    $taggedDecisionNote,
                    $decider->id
                );

                $finalized = true;
                $resultStatus = 'approved';
                return;
            }

            $this->logService->log(
                $repair,
                'transfer_partial_approval',
                'Aprobacion parcial de transferencia',
                [
                    'transfer_request_id' => (int) $lockedTransfer->id,
                    'approved_by_user_id' => (int) $decider->id,
                    'requires_from_approval' => $requiresFromApproval,
                    'requires_to_approval' => $requiresToApproval,
                    'has_from_approval' => $hasFromApproval,
                    'has_to_approval' => $hasToApproval,
                ],
                $taggedDecisionNote,
                $decider->id
            );

            $resultStatus = 'pending';
        });

        return [
            'status' => $resultStatus,
            'finalized' => $finalized,
        ];
    }

    public function cancelTransfer(RepairTransferRequest $transferRequest, User $canceler, int $businessId, ?string $note): void
    {
        if ($transferRequest->status !== 'pending') {
            throw new Exception('Solo puedes cancelar solicitudes pendientes.');
        }

        $canCancel = $transferRequest->requester_id === $canceler->id || $canceler->canManageTeamRepairs();
        if (!$canCancel) {
            throw new Exception('No tienes permisos para cancelar esta solicitud.', 403);
        }

        $transferRequest->forceFill([
            'status' => 'cancelled',
            'decided_by' => $canceler->id,
            'decided_at' => now(),
            'decision_note' => $note,
        ])->save();

        $repair = Repair::query()
            ->whereKey($transferRequest->repair_id)
            ->where('business_id', $businessId)
            ->first();

        if ($repair) {
            $this->logService->log(
                $repair,
                'transfer_cancelled',
                'Solicitud de transferencia cancelada',
                [
                    'transfer_request_id' => (int) $transferRequest->id,
                    'cancelled_by_user_id' => (int) $canceler->id,
                ],
                $note,
                $canceler->id
            );
        }
    }
}
