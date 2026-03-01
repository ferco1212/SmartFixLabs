<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('repairs')) {
            return;
        }

        $hasPhysicalConditionNotes = Schema::hasColumn('repairs', 'physical_condition_notes');
        $hasTermsAccepted = Schema::hasColumn('repairs', 'terms_accepted');
        $hasCustomerSignaturePath = Schema::hasColumn('repairs', 'customer_signature_path');

        if (! $hasPhysicalConditionNotes || ! $hasTermsAccepted || ! $hasCustomerSignaturePath) {
            Schema::table('repairs', function (Blueprint $table) use ($hasPhysicalConditionNotes, $hasTermsAccepted, $hasCustomerSignaturePath) {
                if (! $hasPhysicalConditionNotes) {
                    $table->text('physical_condition_notes')->nullable();
                }

                if (! $hasTermsAccepted) {
                    $table->boolean('terms_accepted')->default(false);
                }

                if (! $hasCustomerSignaturePath) {
                    $table->string('customer_signature_path')->nullable();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('repairs')) {
            return;
        }

        $columnsToDrop = [];
        if (Schema::hasColumn('repairs', 'physical_condition_notes')) {
            $columnsToDrop[] = 'physical_condition_notes';
        }

        if (Schema::hasColumn('repairs', 'terms_accepted')) {
            $columnsToDrop[] = 'terms_accepted';
        }

        if (Schema::hasColumn('repairs', 'customer_signature_path')) {
            $columnsToDrop[] = 'customer_signature_path';
        }

        if ($columnsToDrop !== []) {
            Schema::table('repairs', function (Blueprint $table) use ($columnsToDrop) {
                $table->dropColumn($columnsToDrop);
            });
        }
    }
};
