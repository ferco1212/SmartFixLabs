<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('licenses', function (Blueprint $table) {
            $table->renameColumn('duration_months', 'duration_days');
        });
        
        // Convert existing months to days (approx 30 days per month)
        // Check if there are any records first (optional, but good practice)
        DB::statement('UPDATE licenses SET duration_days = duration_days * 30');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('licenses', function (Blueprint $table) {
            $table->renameColumn('duration_days', 'duration_months');
        });

        // Convert back (approx)
        DB::statement('UPDATE licenses SET duration_months = duration_months / 30');
    }
};
