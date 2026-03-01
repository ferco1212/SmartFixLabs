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
        Schema::create('licenses', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('type'); // demo, solo, team_biz
            $table->integer('duration_months');
            $table->decimal('price', 10, 2)->default(0.00);
            $table->string('status')->default('active'); // active, redeemed, expired
            $table->foreignId('generated_by')->nullable()->constrained('users')->noActionOnDelete();
            $table->foreignId('redeemed_by')->nullable()->constrained('users')->noActionOnDelete();
            $table->timestamp('redeemed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('licenses');
    }
};
