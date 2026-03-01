<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->hardenRepairsRmaColumns();
        $this->hardenRepairUserPivot();
    }

    public function down(): void
    {
        // Intentional no-op: this migration hardens production schema safely.
    }

    private function hardenRepairsRmaColumns(): void
    {
        if (! Schema::hasTable('repairs')) {
            return;
        }

        $hasWarrantyClaim = Schema::hasColumn('repairs', 'is_warranty_claim');
        $hasParentRepairId = Schema::hasColumn('repairs', 'parent_repair_id');

        if (! $hasWarrantyClaim || ! $hasParentRepairId) {
            Schema::table('repairs', function (Blueprint $table) use ($hasWarrantyClaim, $hasParentRepairId) {
                if (! $hasWarrantyClaim) {
                    $table->boolean('is_warranty_claim')->default(false);
                }

                if (! $hasParentRepairId) {
                    $table->unsignedBigInteger('parent_repair_id')->nullable();
                }
            });
        }

        if (Schema::hasColumn('repairs', 'parent_repair_id') && ! $this->hasIndex('repairs', 'repairs_parent_repair_id_index')) {
            Schema::table('repairs', function (Blueprint $table) {
                $table->index('parent_repair_id');
            });
        }

        $fkName = 'repairs_parent_repair_id_foreign';
        $driver = DB::getDriverName();

        if ($this->hasForeignKey('repairs', $fkName) && $driver === 'sqlsrv') {
            $deleteRule = strtoupper((string) $this->getForeignDeleteRule('repairs', $fkName));
            if ($deleteRule !== '' && $deleteRule !== 'NO_ACTION') {
                Schema::table('repairs', function (Blueprint $table) use ($fkName) {
                    $table->dropForeign($fkName);
                });
            }
        }

        if (Schema::hasColumn('repairs', 'parent_repair_id') && ! $this->hasForeignKey('repairs', $fkName)) {
            Schema::table('repairs', function (Blueprint $table) use ($driver) {
                $foreign = $table->foreign('parent_repair_id')->references('id')->on('repairs');

                if ($driver === 'sqlsrv') {
                    $foreign->noActionOnDelete();
                } else {
                    $foreign->nullOnDelete();
                }
            });
        }
    }

    private function hardenRepairUserPivot(): void
    {
        if (! Schema::hasTable('repair_user')) {
            Schema::create('repair_user', function (Blueprint $table) {
                $table->id();
                $table->foreignId('repair_id')->constrained('repairs')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('role')->nullable();
                $table->timestamps();
                $table->unique(['repair_id', 'user_id'], 'repair_user_repair_user_unique');
            });

            return;
        }

        $columnsToAdd = [];
        if (! Schema::hasColumn('repair_user', 'role')) {
            $columnsToAdd[] = 'role';
        }
        if (! Schema::hasColumn('repair_user', 'created_at') || ! Schema::hasColumn('repair_user', 'updated_at')) {
            $columnsToAdd[] = 'timestamps';
        }

        if ($columnsToAdd !== []) {
            Schema::table('repair_user', function (Blueprint $table) use ($columnsToAdd) {
                if (in_array('role', $columnsToAdd, true)) {
                    $table->string('role')->nullable();
                }

                if (in_array('timestamps', $columnsToAdd, true)) {
                    $table->timestamps();
                }
            });
        }

        $this->removeRepairUserOrphans();
        $this->deduplicateRepairUserRows();

        if (! $this->hasIndex('repair_user', 'repair_user_repair_user_unique')) {
            Schema::table('repair_user', function (Blueprint $table) {
                $table->unique(['repair_id', 'user_id'], 'repair_user_repair_user_unique');
            });
        }

        if (! $this->hasForeignKey('repair_user', 'repair_user_repair_id_foreign')) {
            Schema::table('repair_user', function (Blueprint $table) {
                $table->foreign('repair_id')->references('id')->on('repairs')->cascadeOnDelete();
            });
        }

        if (! $this->hasForeignKey('repair_user', 'repair_user_user_id_foreign')) {
            Schema::table('repair_user', function (Blueprint $table) {
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }
    }

    private function removeRepairUserOrphans(): void
    {
        if (! Schema::hasTable('repair_user') || ! Schema::hasTable('repairs') || ! Schema::hasTable('users')) {
            return;
        }

        if (! Schema::hasColumn('repair_user', 'repair_id') || ! Schema::hasColumn('repair_user', 'user_id')) {
            return;
        }

        DB::table('repair_user')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('repairs')
                    ->whereColumn('repairs.id', 'repair_user.repair_id');
            })
            ->delete();

        DB::table('repair_user')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('users')
                    ->whereColumn('users.id', 'repair_user.user_id');
            })
            ->delete();
    }

    private function deduplicateRepairUserRows(): void
    {
        if (! Schema::hasTable('repair_user')) {
            return;
        }

        if (! Schema::hasColumn('repair_user', 'id') || ! Schema::hasColumn('repair_user', 'repair_id') || ! Schema::hasColumn('repair_user', 'user_id')) {
            return;
        }

        $duplicates = DB::table('repair_user')
            ->select('repair_id', 'user_id', DB::raw('COUNT(*) AS total'))
            ->groupBy('repair_id', 'user_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $duplicate) {
            $idsToDelete = DB::table('repair_user')
                ->where('repair_id', $duplicate->repair_id)
                ->where('user_id', $duplicate->user_id)
                ->orderBy('id')
                ->skip(1)
                ->pluck('id');

            if ($idsToDelete->isNotEmpty()) {
                DB::table('repair_user')->whereIn('id', $idsToDelete)->delete();
            }
        }
    }

    private function hasForeignKey(string $table, string $constraint): bool
    {
        $driver = DB::getDriverName();

        if ($driver === 'sqlsrv') {
            return DB::table('INFORMATION_SCHEMA.TABLE_CONSTRAINTS')
                ->where('TABLE_NAME', $table)
                ->where('CONSTRAINT_TYPE', 'FOREIGN KEY')
                ->where('CONSTRAINT_NAME', $constraint)
                ->exists();
        }

        if ($driver === 'mysql') {
            return DB::table('INFORMATION_SCHEMA.TABLE_CONSTRAINTS')
                ->where('TABLE_SCHEMA', DB::getDatabaseName())
                ->where('TABLE_NAME', $table)
                ->where('CONSTRAINT_TYPE', 'FOREIGN KEY')
                ->where('CONSTRAINT_NAME', $constraint)
                ->exists();
        }

        return false;
    }

    private function hasIndex(string $table, string $index): bool
    {
        $driver = DB::getDriverName();

        if ($driver === 'sqlsrv') {
            return DB::table('sys.indexes as i')
                ->join('sys.tables as t', 'i.object_id', '=', 't.object_id')
                ->where('t.name', $table)
                ->where('i.name', $index)
                ->exists();
        }

        if ($driver === 'mysql') {
            return DB::table('INFORMATION_SCHEMA.STATISTICS')
                ->where('TABLE_SCHEMA', DB::getDatabaseName())
                ->where('TABLE_NAME', $table)
                ->where('INDEX_NAME', $index)
                ->exists();
        }

        return false;
    }

    private function getForeignDeleteRule(string $table, string $constraint): ?string
    {
        $driver = DB::getDriverName();

        if ($driver === 'sqlsrv') {
            $result = DB::table('sys.foreign_keys as fk')
                ->join('sys.tables as t', 'fk.parent_object_id', '=', 't.object_id')
                ->where('t.name', $table)
                ->where('fk.name', $constraint)
                ->value('fk.delete_referential_action_desc');

            return is_string($result) ? $result : null;
        }

        if ($driver === 'mysql') {
            $result = DB::table('INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS')
                ->where('CONSTRAINT_SCHEMA', DB::getDatabaseName())
                ->where('TABLE_NAME', $table)
                ->where('CONSTRAINT_NAME', $constraint)
                ->value('DELETE_RULE');

            return is_string($result) ? $result : null;
        }

        return null;
    }
};
