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
        // SQLite doesn't support modifying enum columns in this way.
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE repairs MODIFY COLUMN status ENUM('pending', 'diagnosing', 'repairing', 'ready', 'delivered', 'cancelled', 'in_progress', 'diagnostic', 'testing') DEFAULT 'pending'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("UPDATE repairs SET status = 'diagnosing' WHERE status = 'diagnostic'");
        DB::statement("UPDATE repairs SET status = 'repairing' WHERE status IN ('in_progress', 'testing')");
        DB::statement("ALTER TABLE repairs MODIFY COLUMN status ENUM('pending', 'diagnosing', 'repairing', 'ready', 'delivered', 'cancelled') DEFAULT 'pending'");
    }
};
