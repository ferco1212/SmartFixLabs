<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('repairs', function (Blueprint $table) {
            $table->string('tracking_code', 20)->nullable()->after('ticket_id');
            $table->timestamp('tracking_enabled_at')->nullable()->after('completed_at');
            $table->unique('tracking_code', 'repairs_tracking_code_unique');
        });

        DB::table('repairs')
            ->whereNull('tracking_code')
            ->orderBy('id')
            ->chunkById(200, function ($repairs): void {
                foreach ($repairs as $repair) {
                    DB::table('repairs')
                        ->where('id', $repair->id)
                        ->update([
                            'tracking_code' => $this->generateTrackingCodeRaw(),
                            'tracking_enabled_at' => now(),
                            'updated_at' => now(),
                        ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('repairs', function (Blueprint $table) {
            $table->dropUnique('repairs_tracking_code_unique');
            $table->dropColumn(['tracking_code', 'tracking_enabled_at']);
        });
    }

    private function generateTrackingCodeRaw(): string
    {
        do {
            $raw = Str::upper(Str::random(8));
            $candidate = 'SF-' . substr($raw, 0, 4) . '-' . substr($raw, 4, 4);
        } while (DB::table('repairs')->where('tracking_code', $candidate)->exists());

        return $candidate;
    }
};
