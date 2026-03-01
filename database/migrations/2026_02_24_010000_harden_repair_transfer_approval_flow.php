<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('repair_transfer_requests')) {
            return;
        }

        Schema::table('repair_transfer_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('repair_transfer_requests', 'from_approved_by')) {
                $table->foreignId('from_approved_by')->nullable()->after('from_user_id')->constrained('users')->noActionOnDelete();
            }
            if (!Schema::hasColumn('repair_transfer_requests', 'from_approved_at')) {
                $table->timestamp('from_approved_at')->nullable()->after('from_approved_by');
            }
            if (!Schema::hasColumn('repair_transfer_requests', 'to_approved_by')) {
                $table->foreignId('to_approved_by')->nullable()->after('to_user_id')->constrained('users')->noActionOnDelete();
            }
            if (!Schema::hasColumn('repair_transfer_requests', 'to_approved_at')) {
                $table->timestamp('to_approved_at')->nullable()->after('to_approved_by');
            }
            if (!Schema::hasColumn('repair_transfer_requests', 'owner_approved_by')) {
                $table->foreignId('owner_approved_by')->nullable()->after('decided_by')->constrained('users')->noActionOnDelete();
            }
            if (!Schema::hasColumn('repair_transfer_requests', 'owner_approved_at')) {
                $table->timestamp('owner_approved_at')->nullable()->after('owner_approved_by');
            }
        });

        $this->cancelDuplicatePendingRequests();
        $this->ensureSqlServerPendingUniqueIndex();
    }

    public function down(): void
    {
        if (!Schema::hasTable('repair_transfer_requests')) {
            return;
        }

        if (DB::getDriverName() === 'sqlsrv') {
            DB::statement("
                IF EXISTS (
                    SELECT 1
                    FROM sys.indexes
                    WHERE name = N'repair_transfer_pending_unique'
                      AND object_id = OBJECT_ID(N'repair_transfer_requests')
                )
                DROP INDEX [repair_transfer_pending_unique] ON [repair_transfer_requests]
            ");
        }

        Schema::table('repair_transfer_requests', function (Blueprint $table) {
            if (Schema::hasColumn('repair_transfer_requests', 'owner_approved_at')) {
                $table->dropColumn('owner_approved_at');
            }
            if (Schema::hasColumn('repair_transfer_requests', 'owner_approved_by')) {
                $table->dropConstrainedForeignId('owner_approved_by');
            }
            if (Schema::hasColumn('repair_transfer_requests', 'to_approved_at')) {
                $table->dropColumn('to_approved_at');
            }
            if (Schema::hasColumn('repair_transfer_requests', 'to_approved_by')) {
                $table->dropConstrainedForeignId('to_approved_by');
            }
            if (Schema::hasColumn('repair_transfer_requests', 'from_approved_at')) {
                $table->dropColumn('from_approved_at');
            }
            if (Schema::hasColumn('repair_transfer_requests', 'from_approved_by')) {
                $table->dropConstrainedForeignId('from_approved_by');
            }
        });
    }

    private function cancelDuplicatePendingRequests(): void
    {
        $duplicates = DB::table('repair_transfer_requests')
            ->select('repair_id')
            ->where('status', 'pending')
            ->groupBy('repair_id')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('repair_id');

        foreach ($duplicates as $repairId) {
            $idsToCancel = DB::table('repair_transfer_requests')
                ->where('repair_id', $repairId)
                ->where('status', 'pending')
                ->orderByDesc('id')
                ->skip(1)
                ->pluck('id');

            if ($idsToCancel->isEmpty()) {
                continue;
            }

            DB::table('repair_transfer_requests')
                ->whereIn('id', $idsToCancel)
                ->update([
                    'status' => 'cancelled',
                    'decided_at' => now(),
                    'decision_note' => 'Auto-cancelada por normalizacion de solicitudes duplicadas.',
                    'updated_at' => now(),
                ]);
        }
    }

    private function ensureSqlServerPendingUniqueIndex(): void
    {
        if (DB::getDriverName() !== 'sqlsrv') {
            return;
        }

        DB::statement("
            IF EXISTS (
                SELECT 1
                FROM sys.indexes
                WHERE name = N'repair_transfer_pending_unique'
                  AND object_id = OBJECT_ID(N'repair_transfer_requests')
            )
            DROP INDEX [repair_transfer_pending_unique] ON [repair_transfer_requests]
        ");

        DB::statement("
            CREATE UNIQUE INDEX [repair_transfer_pending_unique]
            ON [repair_transfer_requests] ([repair_id])
            WHERE [status] = 'pending'
        ");
    }
};
