<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneNotificationsCommand extends Command
{
    protected $signature = 'notifications:prune {--days=7 : Retention in days}';

    protected $description = 'Delete old notifications after retention period.';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $cutoff = now()->subDays($days);

        $deleted = DB::table('notifications')
            ->where('created_at', '<', $cutoff)
            ->delete();

        $this->info("Deleted {$deleted} notifications older than {$days} days.");

        return self::SUCCESS;
    }
}
