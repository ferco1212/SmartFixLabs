<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('repairs', function (Blueprint $table) {
            $table->dropUnique('repairs_ticket_id_unique');
            $table->unique(['business_id', 'ticket_id'], 'repairs_business_ticket_unique');
        });
    }

    public function down(): void
    {
        Schema::table('repairs', function (Blueprint $table) {
            $table->dropUnique('repairs_business_ticket_unique');
            $table->unique('ticket_id', 'repairs_ticket_id_unique');
        });
    }
};
