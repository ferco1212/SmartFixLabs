<?php

namespace App\Services;

use App\Models\Repair;
use App\Models\RepairTransferRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class RepairService
{
    private const VIEW_MINE = 'mine';
    private const VIEW_TEAM = 'team';

    /**
     * Retrieves all the necessary data to render the repairs index dashboard.
     */
    public function getIndexData(User $user, int $businessId, Request $request, ?string $forcedView = null): array
    {
        $canManageAssignments = $user->canManageTeamRepairs();
        $statusGroup = (string) $request->query('status_group', '');
        $currentRepairsView = $forcedView ?? ($canManageAssignments ? self::VIEW_TEAM : self::VIEW_MINE);

        $repairsQuery = Repair::with(['brand', 'deviceModel', 'technician', 'assistingTechnicians'])
            ->where('business_id', $businessId);

        if ($currentRepairsView === self::VIEW_MINE) {
            $repairsQuery->where(function (Builder $query) use ($user): void {
                $query->where('technician_id', $user->id)
                    ->orWhere('created_by', $user->id)
                    ->orWhereHas('assistingTechnicians', function (Builder $assistantQuery) use ($user): void {
                        $assistantQuery->where('users.id', $user->id);
                    });
            });
        }

        $repairs = $repairsQuery
            ->when($request->query('priority') === 'high', function (Builder $query): void {
                $query->where('priority', 'high');
            })
            ->when($statusGroup !== '', function (Builder $query) use ($statusGroup): void {
                $statuses = $this->resolveStatusesByGroup($statusGroup);
                if ($statuses !== []) {
                    $query->whereIn('status', $statuses);
                }
            })
            ->when($request->query('q'), function (Builder $query, $value): void {
                $searchTerm = trim((string) $value);
                
                // Normalización: Quitar prefijos que el usuario suele escribir pero no están en DB
                $cleanSearch = $searchTerm;
                if (str_starts_with($searchTerm, '#')) {
                    $cleanSearch = substr($searchTerm, 1);
                } elseif (str_starts_with(strtoupper($searchTerm), 'SF-')) {
                    // Si empieza con SF-, buscamos el código de seguimiento o el ID
                    $cleanSearch = $searchTerm; 
                }

                $query->where(function ($sub) use ($cleanSearch): void {
                    $sub->where('ticket_id', 'like', '%' . $cleanSearch . '%')
                        ->orWhere('customer_name', 'like', '%' . $cleanSearch . '%')
                        ->orWhere('fault_description', 'like', '%' . $cleanSearch . '%')
                        ->orWhere('imei', 'like', '%' . $cleanSearch . '%')
                        ->orWhere('customer_phone', 'like', '%' . $cleanSearch . '%')
                        ->orWhere('tracking_code', 'like', '%' . $cleanSearch . '%');
                });
            })
            ->orderBy('created_at', 'desc')
            ->get();

        $repairs->each(function (Repair $repair) use ($user): void {
            $repair->setAttribute('can_update', \Illuminate\Support\Facades\Gate::forUser($user)->allows('update', $repair));
        });

        $kanban = [
            'diagnostic' => $repairs->whereIn('status', ['pending', 'diagnostic', 'diagnosing']),
            'in_progress' => $repairs->whereIn('status', ['in_progress', 'repairing']),
            'testing' => $repairs->where('status', 'testing'),
            'ready' => $repairs->whereIn('status', ['ready', 'delivered']),
        ];

        $teamMembers = User::query()
            ->where(function (Builder $query) use ($businessId): void {
                $query->where('id', $businessId)
                    ->orWhere('parent_id', $businessId);
            })
            ->orderBy('name')
            ->get();

        $technicians = $teamMembers
            ->filter(fn (User $member): bool => $member->isOperationalTechnician() && $member->isActiveAccount())
            ->values();

        $transferCandidates = $technicians
            ->where('id', '!=', $user->id)
            ->values();

        $requestableRepairs = Repair::query()
            ->where('business_id', $businessId)
            ->where(function (Builder $query) use ($user): void {
                $query->where('technician_id', $user->id)
                    ->orWhereHas('assistingTechnicians', function (Builder $assistantQuery) use ($user): void {
                        $assistantQuery->where('users.id', $user->id);
                    });
            })
            ->orderByDesc('updated_at')
            ->take(40)
            ->get(['id', 'ticket_id', 'customer_name']);

        $incomingTransferRequests = collect();
        $outgoingTransferRequests = RepairTransferRequest::query()
            ->with([
                'repair.deviceModel',
                'requester',
                'fromUser',
                'toUser',
                'fromApprovedBy',
                'toApprovedBy',
                'ownerApprovedBy',
                'decidedBy',
            ])
            ->where('business_id', $businessId)
            ->where('requester_id', $user->id)
            ->latest()
            ->take(20)
            ->get();
        
        $transferService = app(\App\Services\RepairTransferService::class);
        $canApproveTransferRequests = $transferService->canUserApproveTransfers($user, $businessId);

        if ($canApproveTransferRequests) {
            $incomingTransferRequests = RepairTransferRequest::query()
                ->with([
                    'repair.deviceModel',
                    'requester',
                    'fromUser',
                    'toUser',
                    'fromApprovedBy',
                    'toApprovedBy',
                    'ownerApprovedBy',
                ])
                ->where('business_id', $businessId)
                ->where('status', 'pending')
                ->when(!$user->canManageTeamRepairs(), function (Builder $query) use ($user): void {
                    $query->where(function (Builder $scope) use ($user): void {
                        $scope->where('from_user_id', $user->id)
                            ->orWhere('to_user_id', $user->id);
                    });
                })
                ->latest()
                ->get();
        }

        $repairsBaseRoute = $currentRepairsView === self::VIEW_TEAM ? 'repairs.team' : 'repairs.mine';

        return compact(
            'repairs',
            'kanban',
            'technicians',
            'statusGroup',
            'canManageAssignments',
            'canApproveTransferRequests',
            'currentRepairsView',
            'transferCandidates',
            'requestableRepairs',
            'incomingTransferRequests',
            'outgoingTransferRequests',
            'repairsBaseRoute'
        );
    }

    /**
     * @return array<int, string>
     */
    public function resolveStatusesByGroup(string $statusGroup): array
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
}
