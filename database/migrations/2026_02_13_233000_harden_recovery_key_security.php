<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('recovery_key_expires_at')->nullable()->after('recovery_key');
        });

        DB::table('users')
            ->whereNotNull('recovery_key')
            ->orderBy('id')
            ->chunkById(200, function ($users): void {
                foreach ($users as $user) {
                    $key = (string) $user->recovery_key;
                    $alreadyHashed = str_starts_with($key, '$2y$') || str_starts_with($key, '$argon2');

                    DB::table('users')
                        ->where('id', $user->id)
                        ->update([
                            'recovery_key' => $alreadyHashed ? $key : Hash::make($key),
                            'recovery_key_expires_at' => $user->recovery_key_expires_at ?? now()->addDays(365),
                            'updated_at' => now(),
                        ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('recovery_key_expires_at');
        });
    }
};
