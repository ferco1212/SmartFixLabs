<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->text('fault_description')->nullable()->after('device');
            $table->foreignId('created_by')->nullable()->after('items')->constrained('users')->noActionOnDelete();
            $table->foreignId('business_id')->nullable()->after('created_by')->constrained('users')->noActionOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('business_id');
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn('fault_description');
        });
    }
};
