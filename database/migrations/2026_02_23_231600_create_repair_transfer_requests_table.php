<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('repair_transfer_requests')) {
            return;
        }

        Schema::create('repair_transfer_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repair_id')->constrained('repairs')->cascadeOnDelete();
            $table->foreignId('business_id')->constrained('users')->noActionOnDelete();
            $table->foreignId('requester_id')->constrained('users')->noActionOnDelete();
            $table->foreignId('from_user_id')->nullable()->constrained('users')->noActionOnDelete();
            $table->foreignId('to_user_id')->constrained('users')->noActionOnDelete();
            $table->string('status', 20)->default('pending');
            $table->text('reason')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->noActionOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'status'], 'idx_transfer_requests_business_status');
            $table->index(['to_user_id', 'status'], 'idx_transfer_requests_target_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('repair_transfer_requests');
    }
};
