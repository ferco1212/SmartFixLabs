<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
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

    /**
     * Run the migrations.
     */
    public function up(): void
    {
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

        $parentRepairFkName = 'repairs_parent_repair_id_foreign';
        $hasParentRepairFk = $this->hasForeignKey('repairs', $parentRepairFkName);

        if (! $hasParentRepairFk) {
            $driver = DB::getDriverName();

            Schema::table('repairs', function (Blueprint $table) use ($driver) {
                $foreign = $table->foreign('parent_repair_id')->references('id')->on('repairs');

                // SQL Server blocks this FK with SET NULL due multiple cascade paths.
                if ($driver === 'sqlsrv') {
                    $foreign->noActionOnDelete();
                } else {
                    $foreign->nullOnDelete();
                }
            });
        }

        if (!Schema::hasTable('repair_user')) {
            Schema::create('repair_user', function (Blueprint $table) {
                $table->id();
                $table->foreignId('repair_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('role')->nullable(); 
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $hasParentRepairFk = $this->hasForeignKey('repairs', 'repairs_parent_repair_id_foreign');
        $hasWarrantyClaim = Schema::hasColumn('repairs', 'is_warranty_claim');
        $hasParentRepairId = Schema::hasColumn('repairs', 'parent_repair_id');

        if ($hasParentRepairFk || $hasWarrantyClaim || $hasParentRepairId) {
            Schema::table('repairs', function (Blueprint $table) use ($hasParentRepairFk, $hasWarrantyClaim, $hasParentRepairId) {
                if ($hasParentRepairFk) {
                    $table->dropForeign('repairs_parent_repair_id_foreign');
                }

                $columnsToDrop = [];

                if ($hasWarrantyClaim) {
                    $columnsToDrop[] = 'is_warranty_claim';
                }

                if ($hasParentRepairId) {
                    $columnsToDrop[] = 'parent_repair_id';
                }

                if ($columnsToDrop) {
                    $table->dropColumn($columnsToDrop);
                }
            });
        }

        Schema::dropIfExists('repair_user');
    }
};
