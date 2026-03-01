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
        Schema::create('repairs', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_id')->unique(); // e.g., TICKET-2024-001
            
            // Customer Info (To be linked to Customer model later, but keeping text for now as flexible)
            $table->string('customer_name');
            $table->string('customer_phone')->nullable();
            $table->string('customer_email')->nullable();

            // Device Info
            $table->foreignId('brand_id')->nullable()->constrained('brands');
            $table->foreignId('device_model_id')->nullable()->constrained('device_models');
            $table->string('imei')->nullable();
            $table->string('pattern')->nullable(); // Unlock pattern/code
            $table->text('fault_description');
            
            // Status & Priority
            $table->enum('status', ['pending', 'diagnosing', 'repairing', 'ready', 'delivered', 'cancelled'])->default('pending');
            $table->enum('priority', ['normal', 'high', 'low'])->default('normal');
            
            // Financials
            $table->decimal('estimated_cost', 10, 2)->nullable();
            $table->decimal('final_cost', 10, 2)->nullable();
            $table->decimal('advance_payment', 10, 2)->default(0);

            // Access Control & Ownership
            $table->foreignId('technician_id')->nullable()->constrained('users'); // Assigned tech
            $table->foreignId('created_by')->constrained('users'); // Who created the ticket
            $table->foreignId('business_id')->constrained('users'); // The main account owner (for team licenses)
            
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('repairs');
    }
};
