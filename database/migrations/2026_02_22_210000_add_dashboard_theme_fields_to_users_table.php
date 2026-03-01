<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            if (!Schema::hasColumn('users', 'dashboard_accent_color')) {
                $table->string('dashboard_accent_color', 20)->nullable()->after('business_hours');
            }

            if (!Schema::hasColumn('users', 'dashboard_background_path')) {
                $table->string('dashboard_background_path', 500)->nullable()->after('dashboard_accent_color');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            if (Schema::hasColumn('users', 'dashboard_background_path')) {
                $table->dropColumn('dashboard_background_path');
            }

            if (Schema::hasColumn('users', 'dashboard_accent_color')) {
                $table->dropColumn('dashboard_accent_color');
            }
        });
    }
};

