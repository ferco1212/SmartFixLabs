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
        if (! Schema::hasColumn('repairs', 'customer_id')) {
            Schema::table('repairs', function (Blueprint $table) {
                $table->foreignId('customer_id')->nullable()->after('business_id');
            });
        }

        $customerFkName = 'repairs_customer_id_foreign';

        if (! $this->hasForeignKey('repairs', $customerFkName)) {
            $driver = DB::getDriverName();

            Schema::table('repairs', function (Blueprint $table) use ($driver) {
                $foreign = $table->foreign('customer_id')->references('id')->on('customers');

                // SQL Server blocks this FK with SET NULL due multiple cascade paths.
                if ($driver === 'sqlsrv') {
                    $foreign->noActionOnDelete();
                } else {
                    $foreign->nullOnDelete();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $hasCustomerFk = $this->hasForeignKey('repairs', 'repairs_customer_id_foreign');
        $hasCustomerId = Schema::hasColumn('repairs', 'customer_id');

        if (! $hasCustomerFk && ! $hasCustomerId) {
            return;
        }

        Schema::table('repairs', function (Blueprint $table) use ($hasCustomerFk, $hasCustomerId) {
            if ($hasCustomerFk) {
                $table->dropForeign('repairs_customer_id_foreign');
            }

            if ($hasCustomerId) {
                $table->dropColumn('customer_id');
            }
        });
    }
};
