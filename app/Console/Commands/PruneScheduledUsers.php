<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class PruneScheduledUsers extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'users:prune-scheduled';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Permanently delete users scheduled for deletion after grace period.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $dueUsers = User::query()
            ->whereNotNull('scheduled_for_deletion_at')
            ->where('scheduled_for_deletion_at', '<=', now())
            ->orderBy('id')
            ->get();

        if ($dueUsers->isEmpty()) {
            $this->info('No users scheduled for deletion.');
            return self::SUCCESS;
        }

        $this->info("Found {$dueUsers->count()} users scheduled for deletion.");

        foreach ($dueUsers as $user) {
            try {
                DB::transaction(function () use ($user): void {
                    $ownerId = (int) ($user->parent_id ?: $user->id);
                    $isOwner = $ownerId === (int) $user->id;

                    if ($isOwner) {
                        $this->purgeBusinessData($ownerId);

                        $teamUserIds = User::query()
                            ->where('parent_id', $ownerId)
                            ->pluck('id')
                            ->map(fn ($id) => (int) $id)
                            ->all();

                        $this->purgeAuthArtifacts(array_merge([$ownerId], $teamUserIds));

                        if (!empty($teamUserIds)) {
                            User::query()->whereIn('id', $teamUserIds)->delete();
                        }

                        $user->delete();
                        return;
                    }

                    $ownerExists = User::query()->where('id', $ownerId)->exists();
                    $this->purgeOrReassignMemberData((int) $user->id, $ownerExists ? $ownerId : null);
                    $this->purgeAuthArtifacts([(int) $user->id]);
                    $user->delete();
                });

                $this->info("Deleted user ID: {$user->id}");
                Log::info('Pruned scheduled user successfully', [
                    'user_id' => $user->id,
                    'email' => $user->email,
                ]);
            } catch (\Throwable $e) {
                $this->error("Failed to delete user ID {$user->id}: {$e->getMessage()}");
                Log::error('Failed to prune scheduled user', [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return self::SUCCESS;
    }

    private function purgeBusinessData(int $ownerId): void
    {
        // Repairs: required FK columns to users, delete rows before deleting users.
        if ($this->tableHasColumn('repairs', 'business_id')) {
            DB::table('repairs')->where('business_id', $ownerId)->delete();
        }

        if ($this->tableHasColumn('repairs', 'created_by')) {
            DB::table('repairs')->where('created_by', $ownerId)->delete();
        }

        if ($this->tableHasColumn('repairs', 'technician_id')) {
            DB::table('repairs')->where('technician_id', $ownerId)->delete();
        }

        // Other business-scoped records.
        $this->deleteByBusinessId('quotes', $ownerId);
        $this->deleteByBusinessId('inventory_items', $ownerId);
        $this->deleteByBusinessId('online_products', $ownerId);
        $this->deleteByBusinessId('products', $ownerId);
        $this->deleteByBusinessId('repair_transfer_requests', $ownerId);
        $this->deleteByBusinessId('repair_activity_logs', $ownerId);

        // Cleanup creator-owned rows that may not have business_id set.
        $this->deleteByCreator('quotes', $ownerId);
        $this->deleteByCreator('inventory_items', $ownerId);
        $this->deleteByCreator('online_products', $ownerId);
        $this->deleteByCreator('products', $ownerId);
        $this->nullifyActivityActor($ownerId);
    }

    private function purgeOrReassignMemberData(int $userId, ?int $ownerId): void
    {
        // Repairs.created_by is non-null on this project. Reassign when possible.
        if ($this->tableHasColumn('repairs', 'created_by')) {
            if ($ownerId !== null && $ownerId !== $userId) {
                DB::table('repairs')->where('created_by', $userId)->update(['created_by' => $ownerId]);
            } else {
                DB::table('repairs')->where('created_by', $userId)->delete();
            }
        }

        if ($this->tableHasColumn('repairs', 'technician_id')) {
            DB::table('repairs')->where('technician_id', $userId)->update(['technician_id' => null]);
        }

        $this->reassignOrDeleteCreatorRows('quotes', $userId, $ownerId);
        $this->reassignOrDeleteCreatorRows('inventory_items', $userId, $ownerId);
        $this->reassignOrDeleteCreatorRows('online_products', $userId, $ownerId);
        $this->reassignOrDeleteCreatorRows('products', $userId, $ownerId);
        $this->reassignTransferRequests($userId, $ownerId);
        $this->nullifyActivityActor($userId);
    }

    private function reassignOrDeleteCreatorRows(string $table, int $userId, ?int $ownerId): void
    {
        if (!$this->tableHasColumn($table, 'created_by')) {
            return;
        }

        if ($ownerId !== null && $ownerId !== $userId) {
            DB::table($table)->where('created_by', $userId)->update(['created_by' => $ownerId]);
            return;
        }

        DB::table($table)->where('created_by', $userId)->delete();
    }

    private function deleteByBusinessId(string $table, int $businessId): void
    {
        if ($this->tableHasColumn($table, 'business_id')) {
            DB::table($table)->where('business_id', $businessId)->delete();
        }
    }

    private function deleteByCreator(string $table, int $userId): void
    {
        if ($this->tableHasColumn($table, 'created_by')) {
            DB::table($table)->where('created_by', $userId)->delete();
        }
    }

    private function reassignTransferRequests(int $userId, ?int $ownerId): void
    {
        if (!Schema::hasTable('repair_transfer_requests')) {
            return;
        }

        if ($ownerId !== null && $ownerId !== $userId) {
            $nonNullableColumns = ['requester_id', 'from_user_id', 'to_user_id'];
            foreach ($nonNullableColumns as $column) {
                if ($this->tableHasColumn('repair_transfer_requests', $column)) {
                    DB::table('repair_transfer_requests')
                        ->where($column, $userId)
                        ->update([$column => $ownerId]);
                }
            }
        } else {
            DB::table('repair_transfer_requests')
                ->where(function ($query) use ($userId): void {
                    $query->where('requester_id', $userId)
                        ->orWhere('from_user_id', $userId)
                        ->orWhere('to_user_id', $userId);
                })
                ->delete();
        }

        $nullableColumns = ['decided_by', 'from_approved_by', 'to_approved_by', 'owner_approved_by'];
        foreach ($nullableColumns as $column) {
            if ($this->tableHasColumn('repair_transfer_requests', $column)) {
                DB::table('repair_transfer_requests')
                    ->where($column, $userId)
                    ->update([$column => null]);
            }
        }
    }

    private function nullifyActivityActor(int $userId): void
    {
        if ($this->tableHasColumn('repair_activity_logs', 'actor_user_id')) {
            DB::table('repair_activity_logs')
                ->where('actor_user_id', $userId)
                ->update(['actor_user_id' => null]);
        }
    }

    private function purgeAuthArtifacts(array $userIds): void
    {
        $userIds = array_values(array_unique(array_filter($userIds, fn ($id) => is_int($id) && $id > 0)));
        if ($userIds === []) {
            return;
        }

        if ($this->tableHasColumn('sessions', 'user_id')) {
            DB::table('sessions')->whereIn('user_id', $userIds)->delete();
        }

        if ($this->tableHasColumn('model_has_roles', 'model_id')) {
            $query = DB::table('model_has_roles')->whereIn('model_id', $userIds);
            if ($this->tableHasColumn('model_has_roles', 'model_type')) {
                $query->where('model_type', User::class);
            }
            $query->delete();
        }

        if ($this->tableHasColumn('model_has_permissions', 'model_id')) {
            $query = DB::table('model_has_permissions')->whereIn('model_id', $userIds);
            if ($this->tableHasColumn('model_has_permissions', 'model_type')) {
                $query->where('model_type', User::class);
            }
            $query->delete();
        }

        if ($this->tableHasColumn('personal_access_tokens', 'tokenable_id')
            && $this->tableHasColumn('personal_access_tokens', 'tokenable_type')) {
            DB::table('personal_access_tokens')
                ->where('tokenable_type', User::class)
                ->whereIn('tokenable_id', $userIds)
                ->delete();
        }
    }

    private function tableHasColumn(string $table, string $column): bool
    {
        return Schema::hasTable($table) && Schema::hasColumn($table, $column);
    }
}
