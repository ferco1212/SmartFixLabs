<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'current_section')) {
                $table->string('current_section', 120)->nullable()->after('dashboard_background_path');
            }

            if (!Schema::hasColumn('users', 'last_seen_at')) {
                $table->timestamp('last_seen_at')->nullable()->after('current_section');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = [];

            if (Schema::hasColumn('users', 'last_seen_at')) {
                $columns[] = 'last_seen_at';
            }

            if (Schema::hasColumn('users', 'current_section')) {
                $columns[] = 'current_section';
            }

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
