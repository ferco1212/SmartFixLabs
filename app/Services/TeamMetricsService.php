<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TeamMetricsService
{
    public function getTeamMetrics(array $workerIds, bool $isSuperAdminView, int $businessOwnerId): array
    {
        $createdTodayByWorker = [];
        $assignedActiveByWorker = [];
        $deliveredTodayByWorker = [];

        if ($workerIds !== [] && Schema::hasTable('repairs')) {
            $todayStart = now()->startOfDay();

            $createdTodayQuery = DB::table('repairs')
                ->select('created_by', DB::raw('COUNT(*) as total'))
                ->whereIn('created_by', $workerIds)
                ->where('created_at', '>=', $todayStart)
                ->groupBy('created_by');

            if (!$isSuperAdminView) {
                $createdTodayQuery->where('business_id', $businessOwnerId);
            }

            $createdTodayByWorker = $createdTodayQuery
                ->pluck('total', 'created_by')
                ->map(fn ($value) => (int) $value)
                ->all();

            $assignedActiveQuery = DB::table('repairs')
                ->select('technician_id', DB::raw('COUNT(*) as total'))
                ->whereIn('technician_id', $workerIds)
                ->whereNotIn('status', ['delivered', 'cancelled'])
                ->groupBy('technician_id');

            if (!$isSuperAdminView) {
                $assignedActiveQuery->where('business_id', $businessOwnerId);
            }

            $assignedActiveByWorker = $assignedActiveQuery
                ->pluck('total', 'technician_id')
                ->map(fn ($value) => (int) $value)
                ->all();

            $deliveredTodayQuery = DB::table('repairs')
                ->select('technician_id', DB::raw('COUNT(*) as total'))
                ->whereIn('technician_id', $workerIds)
                ->where('status', 'delivered')
                ->where(function ($query) use ($todayStart): void {
                    $query->where('completed_at', '>=', $todayStart)
                        ->orWhere(function ($fallback) use ($todayStart): void {
                            $fallback->whereNull('completed_at')
                                ->where('updated_at', '>=', $todayStart);
                        });
                })
                ->groupBy('technician_id');

            if (!$isSuperAdminView) {
                $deliveredTodayQuery->where('business_id', $businessOwnerId);
            }

            $deliveredTodayByWorker = $deliveredTodayQuery
                ->pluck('total', 'technician_id')
                ->map(fn ($value) => (int) $value)
                ->all();
        }

        return [
            'createdTodayByWorker' => $createdTodayByWorker,
            'assignedActiveByWorker' => $assignedActiveByWorker,
            'deliveredTodayByWorker' => $deliveredTodayByWorker,
        ];
    }

    public function attachMetricsToUsers($users, array $metrics): mixed
    {
        $onlineCutoff = now()->subMinutes(2);
        $createdTodayByWorker = $metrics['createdTodayByWorker'];
        $assignedActiveByWorker = $metrics['assignedActiveByWorker'];
        $deliveredTodayByWorker = $metrics['deliveredTodayByWorker'];

        return $users->map(function (User $user) use (
            $createdTodayByWorker,
            $assignedActiveByWorker,
            $deliveredTodayByWorker,
            $onlineCutoff
        ) {
            $userId = (int) $user->id;
            $user->setAttribute('tickets_created_today', (int) ($createdTodayByWorker[$userId] ?? 0));
            $user->setAttribute('tickets_assigned_active', (int) ($assignedActiveByWorker[$userId] ?? 0));
            $user->setAttribute('tickets_delivered_today', (int) ($deliveredTodayByWorker[$userId] ?? 0));
            $user->setAttribute(
                'is_online_now',
                $user->last_seen_at !== null && $user->last_seen_at->greaterThanOrEqualTo($onlineCutoff)
            );
            $user->setAttribute('owner_name', $user->parent?->name);

            return $user;
        });
    }

    public function buildTeamMetricsSummary($users): array
    {
        return [
            'workers_total' => $users->count(),
            'workers_online' => $users->filter(fn (User $user) => (bool) $user->getAttribute('is_online_now'))->count(),
            'tickets_created_today' => $users->sum(fn (User $user) => (int) $user->getAttribute('tickets_created_today')),
            'tickets_assigned_active' => $users->sum(fn (User $user) => (int) $user->getAttribute('tickets_assigned_active')),
            'tickets_delivered_today' => $users->sum(fn (User $user) => (int) $user->getAttribute('tickets_delivered_today')),
        ];
    }
}
