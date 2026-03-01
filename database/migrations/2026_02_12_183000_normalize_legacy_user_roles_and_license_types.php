<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_role_license_normalization_snapshots', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique();
            $table->string('old_role')->nullable();
            $table->string('old_license_type')->nullable();
            $table->timestamps();
        });

        DB::transaction(function () {
            $now = now();
            $snapshots = DB::table('users')
                ->select(['id', 'role', 'license_type'])
                ->get()
                ->map(function ($user) use ($now) {
                    return [
                        'user_id' => $user->id,
                        'old_role' => $user->role,
                        'old_license_type' => $user->license_type,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                })
                ->all();

            if (!empty($snapshots)) {
                DB::table('user_role_license_normalization_snapshots')->insert($snapshots);
            }

            DB::table('users')->where('role', 'superadmin')->update(['role' => 'super_admin']);
            DB::table('users')->where('role', 'admin')->update(['role' => 'talle']);
            DB::table('users')->where('role', 'technician')->update(['role' => 'tech']);

            // Optional normalization for legacy license types used in older seeders.
            DB::table('users')->where('license_type', 'unlimited')->update(['license_type' => 'super_admin']);
            DB::table('users')->where('license_type', 'team')->update(['license_type' => 'team_biz']);
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('user_role_license_normalization_snapshots')) {
            return;
        }

        DB::transaction(function () {
            $snapshots = DB::table('user_role_license_normalization_snapshots')
                ->select(['user_id', 'old_role', 'old_license_type'])
                ->get();

            foreach ($snapshots as $snapshot) {
                DB::table('users')
                    ->where('id', $snapshot->user_id)
                    ->update([
                        'role' => $snapshot->old_role,
                        'license_type' => $snapshot->old_license_type,
                        'updated_at' => now(),
                    ]);
            }
        });

        Schema::dropIfExists('user_role_license_normalization_snapshots');
    }
};
