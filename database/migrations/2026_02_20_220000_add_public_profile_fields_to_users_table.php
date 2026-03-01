<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'is_public_profile')) {
                $table->boolean('is_public_profile')->default(false)->after('status');
            }

            if (!Schema::hasColumn('users', 'public_bio')) {
                $table->string('public_bio', 500)->nullable()->after('is_public_profile');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'public_bio')) {
                $table->dropColumn('public_bio');
            }

            if (Schema::hasColumn('users', 'is_public_profile')) {
                $table->dropColumn('is_public_profile');
            }
        });
    }
};
