<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('repair_activity_logs')) {
            return;
        }

        Schema::create('repair_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repair_id')->constrained('repairs')->cascadeOnDelete();
            $table->foreignId('business_id')->constrained('users')->noActionOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->noActionOnDelete();
            $table->string('event_type', 80);
            $table->string('summary', 255);
            $table->text('details')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['business_id', 'repair_id', 'created_at'], 'idx_repair_activity_business_repair_created');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('repair_activity_logs');
    }
};
