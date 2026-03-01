<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\Repair;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $businessId = $this->getBusinessId();
        $canManageAssignments = $user->canManageTeamRepairs();

        $baseRepairsQuery = $this->scopedRepairsQuery($user, $businessId, $canManageAssignments);

        $incomeMonth = (clone $baseRepairsQuery)
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('advance_payment');

        $statusSummary = (clone $baseRepairsQuery)
            ->selectRaw("SUM(CASE WHEN status IN ('pending','diagnostic','diagnosing','in_progress','repairing','testing','ready') THEN 1 ELSE 0 END) AS active_repairs")
            ->selectRaw("SUM(CASE WHEN status IN ('pending','diagnostic','diagnosing','in_progress','repairing','testing','ready') AND priority = 'high' THEN 1 ELSE 0 END) AS urgent_repairs")
            ->first();
        $activeRepairs = (int) ($statusSummary->active_repairs ?? 0);
        $urgentRepairs = (int) ($statusSummary->urgent_repairs ?? 0);

        $statusBuckets = (clone $baseRepairsQuery)
            ->selectRaw("SUM(CASE WHEN status IN ('pending','diagnostic','diagnosing') THEN 1 ELSE 0 END) AS waiting")
            ->selectRaw("SUM(CASE WHEN status IN ('in_progress','repairing') THEN 1 ELSE 0 END) AS progress")
            ->selectRaw("SUM(CASE WHEN status = 'testing' THEN 1 ELSE 0 END) AS testing")
            ->selectRaw("SUM(CASE WHEN status IN ('ready','delivered') THEN 1 ELSE 0 END) AS ready")
            ->first();

        $ticketFlow = [
            'diagnostic' => (int) ($statusBuckets->waiting ?? 0),
            'in_progress' => (int) ($statusBuckets->progress ?? 0),
            'testing' => (int) ($statusBuckets->testing ?? 0),
            'ready' => (int) ($statusBuckets->ready ?? 0),
        ];

        $newCustomers = (clone $baseRepairsQuery)
            ->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])
            ->distinct('customer_name')
            ->count('customer_name');

        $stockAlerts = InventoryItem::where('business_id', $businessId)
            ->where('stock', '<=', 5)
            ->count();

        $recentRepairs = Repair::query()
            ->where('business_id', $businessId)
            ->with(['deviceModel', 'technician'])
            ->orderByDesc('updated_at')
            ->take(20)
            ->get();

        $teamPresence = collect();
        $workloadByTechnician = collect();

        if ($canManageAssignments) {
            $teamPresence = User::query()
                ->where('parent_id', $businessId)
                ->whereIn('role', [User::ROLE_TECH, User::ROLE_INDIVIDUAL])
                ->orderBy('name')
                ->get(['id', 'name', 'role', 'status', 'current_section', 'last_seen_at'])
                ->map(function (User $member) {
                    $member->setAttribute(
                        'is_online',
                        $member->last_seen_at !== null && $member->last_seen_at->greaterThanOrEqualTo(now()->subMinutes(2))
                    );

                    return $member;
                });

            $activeStatuses = ['pending', 'diagnostic', 'diagnosing', 'in_progress', 'repairing', 'testing', 'ready'];
            $activeRepairsByTech = Repair::query()
                ->where('business_id', $businessId)
                ->whereIn('status', $activeStatuses)
                ->selectRaw('technician_id, COUNT(*) as total')
                ->groupBy('technician_id')
                ->pluck('total', 'technician_id');

            $workloadByTechnician = User::query()
                ->where('id', $businessId)
                ->orWhere('parent_id', $businessId)
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(function (User $member) use ($activeRepairsByTech) {
                    $member->setAttribute('active_repairs', (int) ($activeRepairsByTech[$member->id] ?? 0));

                    return $member;
                });
        }

        return view(
            'dashboard.index',
            compact(
                'incomeMonth',
                'activeRepairs',
                'urgentRepairs',
                'newCustomers',
                'stockAlerts',
                'recentRepairs',
                'ticketFlow',
                'canManageAssignments',
                'teamPresence',
                'workloadByTechnician'
            )
        );
    }

    private function scopedRepairsQuery(User $user, int $businessId, bool $canManageAssignments): Builder
    {
        $query = Repair::query()->where('business_id', $businessId);

        if ($canManageAssignments) {
            return $query;
        }

        return $query->where(function (Builder $scope) use ($user) {
            $scope->where('technician_id', $user->id)
                ->orWhereHas('assistingTechnicians', function (Builder $assistantScope) use ($user) {
                    $assistantScope->where('users.id', $user->id);
                });
        });
    }

    private function getBusinessId(): int
    {
        $user = Auth::user();

        return $user->parent_id ?: $user->id;
    }
}
