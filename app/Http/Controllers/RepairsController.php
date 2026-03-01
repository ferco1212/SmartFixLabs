<?php

namespace App\Http\Controllers;

use App\Models\Repair;
use App\Models\RepairTransferRequest;
use App\Models\User;
use App\Enums\RepairStatus;
use App\Http\Requests\UpdateRepairRequest;
use App\Http\Requests\UpdateRepairStatusRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RepairsController extends Controller
{
    private const VIEW_MINE = 'mine';
    private const VIEW_TEAM = 'team';

    public function index(Request $request, \App\Services\RepairService $repairService)
    {
        return $this->renderRepairsIndex($request, $repairService);
    }

    public function mine(Request $request, \App\Services\RepairService $repairService)
    {
        return $this->renderRepairsIndex($request, $repairService, self::VIEW_MINE);
    }

    public function team(Request $request, \App\Services\RepairService $repairService)
    {
        return $this->renderRepairsIndex($request, $repairService, self::VIEW_TEAM);
    }

    private function renderRepairsIndex(Request $request, \App\Services\RepairService $repairService, ?string $forcedView = null)
    {
        $user = Auth::user();
        $businessId = $this->getBusinessId();
        
        $data = $repairService->getIndexData($user, $businessId, $request, $forcedView);

        return view('repairs.index', $data);
    }

    public function show(Repair $repair)
    {
        Gate::authorize('view', $repair);

        $repair->load([
            'brand',
            'deviceModel',
            'technician',
            'creator',
            'parts',
            'assistingTechnicians',
            'parentRepair',
            'transferRequests.requester',
            'transferRequests.fromUser',
            'transferRequests.toUser',
            'transferRequests.decidedBy',
            'activityLogs.actor',
        ]);

        $inventoryItems = \App\Models\InventoryItem::where('business_id', $this->getBusinessId())
            ->where('stock', '>', 0)
            ->where('is_active', true)
            ->get();

        return view('repairs.show', compact('repair', 'inventoryItems'));
    }

    public function receipt(Repair $repair)
    {
        Gate::authorize('view', $repair);

        if (!in_array($repair->status, ['ready', 'delivered'], true)) {
            abort(403, 'El recibo solo esta disponible cuando el ticket esta listo para entrega o entregado.');
        }

        $repair->load(['brand', 'deviceModel', 'technician']);

        return view('repairs.receipt', compact('repair'));
    }

    public function destroy(Request $request, Repair $repair)
    {
        Gate::authorize('delete', $repair);

        $initialStatuses = ['pending', 'diagnostic', 'diagnosing'];
        if (!in_array($repair->status, $initialStatuses, true)) {
            $validated = $request->validate([
                'delete_reason' => 'required|string|min:10|max:1000',
            ], [
                'delete_reason.required' => 'Debes indicar el motivo para eliminar un ticket fuera del estado inicial.',
            ]);

            \Log::warning('Reparacion eliminada fuera de estado inicial.', [
                'repair_id' => $repair->id,
                'ticket_id' => $repair->ticket_id,
                'status' => $repair->status,
                'delete_reason' => $validated['delete_reason'],
                'deleted_by' => Auth::id(),
            ]);
        }

        $this->logRepairEvent(
            $repair,
            'repair_deleted',
            'Ticket eliminado',
            [
                'deleted_by_user_id' => (int) Auth::id(),
            ]
        );
        $repair->delete();

        return back()->with('success', 'Reparacion eliminada correctamente.');
    }

    public function createWarranty(Request $request, Repair $repair, \App\Actions\Repairs\CreateWarrantyTicketAction $action)
    {
        $businessId = $this->getBusinessId();

        if ((int) $repair->business_id !== $businessId) {
            abort(403);
        }

        try {
            $newRepair = $action->execute(
                $repair,
                $businessId,
                Auth::id(),
                fn () => $this->generateBusinessTicketId($businessId)
            );

            return redirect()
                ->route('repairs.show', $newRepair)
                ->with('success', 'Ticket de Garantia (RMA) generado exitosamente bajo el ID ' . $newRepair->ticket_id);
        } catch (\Exception $e) {
            $errorMsg = $e->getMessage() === 'Invalid source repair for warranty claim.'
                ? 'El ticket no es elegible para garantia.'
                : 'No se pudo crear el ticket de garantia. Intenta nuevamente.';
            return redirect()->back()->with('error', $errorMsg);
        }
    }

    public function updateLegalDetails(\App\Http\Requests\UpdateRepairLegalDetailsRequest $request, Repair $repair, \App\Actions\Repairs\UpdateRepairLegalDetailsAction $action)
    {
        $businessId = $this->getBusinessId();

        if ((int) $repair->business_id !== $businessId) {
            abort(403);
        }

        try {
            $validated = $request->validated();
            $action->execute($repair, $validated, Auth::id());

            return redirect()->route('repairs.show', $repair)->with('success', 'Detalles de ingreso actualizados (registro legal guardado).');
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error actualizando detalles legales: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Ocurrió un error al actualizar los detalles. Intente de nuevo.');
        }
    }

    public function updateStatus(UpdateRepairStatusRequest $request, \App\Actions\Repairs\UpdateRepairStatusAction $updateStatusAction)
    {
        try {
            $validated = $request->validated();
            $statusMap = [
                'diagnostic' => \App\Enums\RepairStatus::Diagnostic->value,
                'in_progress' => \App\Enums\RepairStatus::InProgress->value,
                'testing' => \App\Enums\RepairStatus::Testing->value,
                'ready' => \App\Enums\RepairStatus::Ready->value,
                'delivered' => \App\Enums\RepairStatus::Delivered->value,
            ];

            $newStatus = $statusMap[$validated['status_group']] ?? null;

            if (!$newStatus) {
                return response()->json(['success' => false, 'message' => 'Grupo de estado invalido.'], 400);
            }

            $repair = $this->findRepairByTicketId((string) $validated['ticket_id']);
            if (!$repair) {
                return response()->json(['success' => false, 'message' => 'Ticket no encontrado.'], 404);
            }

            Gate::authorize('update', $repair);
            
            $updated = $updateStatusAction->execute($repair, $newStatus, null, Auth::user());
            if (!$updated) {
                return response()->json(['success' => false, 'message' => 'No se pudo actualizar el ticket.'], 422);
            }

            return response()->json(['success' => true, 'message' => 'Estado actualizado.']);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error actualizando estado de reparacion: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error interno del servidor.'], 500);
        }
    }

    public function update(UpdateRepairRequest $request, \App\Actions\Repairs\UpdateRepairStatusAction $updateStatusAction)
    {
        try {
            $validated = $request->validated();
            $user = Auth::user();
            $canManageAssignments = $user->canManageTeamRepairs();

            $repair = $this->findRepairByTicketId((string) $validated['ticket_id']);
            if (!$repair) {
                return response()->json(['success' => false, 'message' => 'Ticket no encontrado.'], 404);
            }

            Gate::authorize('update', $repair);
            $previousTechnicianId = (int) ($repair->technician_id ?? 0);
            
            $updated = $updateStatusAction->execute(
                $repair, 
                (string) $validated['status'], 
                $validated['technician_notes'] ?? null, 
                $user
            );
            
            if (!$updated) {
                return response()->json(['success' => false, 'message' => 'No se pudo actualizar el ticket.'], 422);
            }

            if ($canManageAssignments && isset($validated['technician_id'])) {
                $newTechnicianId = (int) $validated['technician_id'];
                $businessId = $this->getBusinessId();
                $selectedTechnician = $this->teamUsersQuery($businessId)
                    ->where('id', $newTechnicianId)
                    ->first();

                if (
                    !$selectedTechnician
                    || !$selectedTechnician->isOperationalTechnician()
                    || !$selectedTechnician->isActiveAccount()
                ) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Tecnico seleccionado invalido o inactivo.',
                    ], 422);
                }

                $repair->forceFill(['technician_id' => $newTechnicianId])->save();

                if ($previousTechnicianId !== $newTechnicianId) {
                    $this->logRepairEvent(
                        $repair,
                        'assignment_changed',
                        'Tecnico responsable reasignado',
                        [
                            'from_user_id' => $previousTechnicianId > 0 ? $previousTechnicianId : null,
                            'to_user_id' => $newTechnicianId,
                        ]
                    );
                }
            }

            if (isset($validated['assisting_technicians'])) {
                if (!$canManageAssignments) {
                    return response()->json([
                        'success' => false,
                        'message' => 'No tienes permisos para modificar tecnicos asistentes.',
                    ], 403);
                }

                $businessId = $this->getBusinessId();
                $requestedTechIds = collect($validated['assisting_technicians'])
                    ->map(fn ($id) => (int) $id)
                    ->filter(fn ($id) => $id > 0)
                    ->unique()
                    ->values();

                $allowedTechIds = $this->teamUsersQuery($businessId)
                    ->get()
                    ->filter(fn (User $candidate): bool => $candidate->isOperationalTechnician() && $candidate->isActiveAccount())
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id);

                $invalidTechIds = $requestedTechIds->diff($allowedTechIds)->values();
                if ($invalidTechIds->isNotEmpty()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Uno o mas tecnicos asistentes no pertenecen al negocio.',
                    ], 422);
                }

                $syncData = [];
                foreach ($requestedTechIds as $id) {
                    $syncData[$id] = ['role' => 'assistant'];
                }

                $repair->assistingTechnicians()->sync($syncData);
                $this->logRepairEvent(
                    $repair,
                    'assistants_updated',
                    'Tecnicos asistentes actualizados',
                    [
                        'assistant_user_ids' => $requestedTechIds->all(),
                    ]
                );
            }

            return response()->json(['success' => true, 'message' => 'Reparacion actualizada correctamente.']);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error actualizando reparacion: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error al actualizar.'], 500);
        }
    }

    public function requestTransfer(Request $request, \App\Services\RepairTransferService $transferService)
    {
        $user = Auth::user();
        
        $validated = $request->validate([
            'ticket_id' => ['required', 'string'],
            'to_user_id' => ['required', 'integer', 'exists:users,id'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $repair = $this->findRepairByTicketId($validated['ticket_id']);
        if (!$repair) {
            return back()->with('error', 'No se encontro el ticket seleccionado.');
        }

        Gate::authorize('update', $repair);

        try {
            $transferService->requestTransfer($repair, $user, (int) $validated['to_user_id'], $validated['reason'] ?? null);
            return back()->with('success', 'Solicitud de transferencia enviada para aprobacion.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function decideTransfer(Request $request, RepairTransferRequest $transferRequest, \App\Services\RepairTransferService $transferService)
    {
        $user = Auth::user();
        $businessId = $this->getBusinessId();

        if ((int) $transferRequest->business_id !== $businessId) {
            abort(403);
        }

        if (!$transferService->canUserDecideTransfer($user, $transferRequest)) {
            abort(403);
        }

        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'decision_note' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $result = $transferService->decideTransfer(
                $transferRequest, 
                $user, 
                $validated['decision'], 
                $validated['decision_note'] ?? null,
                $businessId
            );

            if ($result['status'] === 'rejected') {
                return back()->with('success', 'Solicitud de transferencia rechazada.');
            }

            if ($result['finalized']) {
                return back()->with('success', 'Transferencia aprobada y ticket reasignado.');
            }

            $pendingTransfer = $transferRequest->fresh();
            $pendingLabels = $pendingTransfer
                ? $transferService->resolvePendingTransferApprovalLabels($pendingTransfer, $businessId)
                : [];
            $pendingMessage = $pendingLabels === []
                ? 'Aprobacion registrada. Queda pendiente otra validacion.'
                : 'Aprobacion registrada. Falta aprobacion de: ' . implode(', ', $pendingLabels) . '.';

            return back()->with('success', $pendingMessage);

        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function cancelTransfer(Request $request, RepairTransferRequest $transferRequest, \App\Services\RepairTransferService $transferService)
    {
        $user = Auth::user();
        $businessId = $this->getBusinessId();

        if ((int) $transferRequest->business_id !== $businessId) {
            abort(403);
        }

        $validated = $request->validate([
            'decision_note' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $transferService->cancelTransfer($transferRequest, $user, $businessId, $validated['decision_note'] ?? null);
            return back()->with('success', 'Solicitud de transferencia cancelada.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    private function getBusinessId(): int
    {
        $user = Auth::user();

        return $user->parent_id ?: $user->id;
    }

    private function teamUsersQuery(int $businessId): Builder
    {
        return User::query()
            ->where(function (Builder $query) use ($businessId): void {
                $query->where('id', $businessId)
                    ->orWhere('parent_id', $businessId);
            });
    }

    private function getBusinessIdFromUser(User $user): int
    {
        return (int) ($user->parent_id ?: $user->id);
    }

    private function logRepairEvent(
        Repair $repair,
        string $eventType,
        string $summary,
        array $metadata = [],
        ?string $details = null
    ): void {
        app(\App\Services\RepairLogService::class)->log($repair, $eventType, $summary, $metadata, $details);
    }

    private function findRepairByTicketId(string $ticketId): ?Repair
    {
        return Repair::query()
            ->with(['brand', 'deviceModel', 'technician', 'assistingTechnicians'])
            ->where('ticket_id', $ticketId)
            ->where('business_id', $this->getBusinessId())
            ->first();
    }

    private function generateBusinessTicketId(int $businessId): string
    {
        $datePrefix = now()->format('Ymd');
        $lastTicket = Repair::query()
            ->where('business_id', $businessId)
            ->where('ticket_id', 'like', "T-$datePrefix-%")
            ->orderByDesc('id')
            ->value('ticket_id');

        $sequence = 1;

        if (is_string($lastTicket) && preg_match('/^T-\d{8}-(\d{4})$/', $lastTicket, $matches) === 1) {
            $sequence = ((int) $matches[1]) + 1;
        }

        return 'T-' . $datePrefix . '-' . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * @return array<int, string>
     */
    private function resolveStatusesByGroup(string $statusGroup): array
    {
        return match ($statusGroup) {
            'diagnostic' => ['pending', 'diagnostic', 'diagnosing'],
            'in_progress' => ['in_progress', 'repairing'],
            'testing' => ['testing'],
            'ready' => ['ready', 'delivered'],
            'delivered' => ['delivered'],
            default => [],
        };
    }

    private function isDuplicateKeyException(QueryException $e): bool
    {
        $message = strtolower($e->getMessage());

        return str_contains($message, 'duplicate')
            || str_contains($message, 'unique')
            || str_contains($message, 'sqlstate[23000]')
            || str_contains($message, 'sqlstate[23505]');
    }

    public function addPart(Request $request, Repair $repair, \App\Services\RepairInventoryService $inventoryService)
    {
        Gate::authorize('update', $repair);

        $validated = $request->validate([
            'inventory_item_id' => 'required|exists:inventory_items,id',
            'quantity' => 'required|integer|min:1',
        ]);

        $success = $inventoryService->addPart(
            $repair,
            (int) $validated['inventory_item_id'],
            (int) $validated['quantity'],
            $this->getBusinessId()
        );

        if (!$success) {
            return back()->with('error', 'Stock insuficiente para el repuesto seleccionado.');
        }

        return back()->with('success', 'Repuesto anadido al ticket.');
    }

    public function removePart(Repair $repair, \App\Models\InventoryItem $inventoryItem, \App\Services\RepairInventoryService $inventoryService)
    {
        Gate::authorize('update', $repair);

        if ($inventoryItem->business_id !== $this->getBusinessId()) {
            abort(403);
        }

        $inventoryService->removePart($repair, $inventoryItem);

        return back()->with('success', 'Repuesto removido del ticket y stock restaurado.');
    }
}
