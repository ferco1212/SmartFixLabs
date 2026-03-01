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
        // Get all repairs with an advance payment greater than 0
        $repairs = DB::table('repairs')->where('advance_payment', '>', 0)->get();

        $payments = [];
        $now = now();

        foreach ($repairs as $repair) {
            $payments[] = [
                'business_id' => $repair->business_id,
                'repair_id' => $repair->id,
                'created_by' => $repair->created_by,
                'amount' => $repair->advance_payment,
                'payment_method' => 'cash', // Default to cash since we didn't track it before
                'payment_type' => 'advance',
                'notes' => 'Migrado automáticamente desde el registro del ticket.',
                'created_at' => $repair->created_at,
                'updated_at' => $now,
            ];
        }

        // Insert in chunks to avoid memory issues
        foreach (array_chunk($payments, 500) as $chunk) {
            DB::table('payments')->insert($chunk);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Delete all payments that were marked as automatically migrated advance payments
        DB::table('payments')
            ->where('payment_type', 'advance')
            ->where('notes', 'Migrado automáticamente desde el registro del ticket.')
            ->delete();
    }
};
