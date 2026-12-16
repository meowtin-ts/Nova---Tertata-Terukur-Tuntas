<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use Illuminate\Console\Command;

class ResetActivityLogs extends Command
{
    protected $signature = 'activity-logs:reset {--days=7 : Retention period in days}';

    protected $description = 'Reset Activity Log records older than the weekly retention period';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $cutoff = now()->subDays($days);

        $deleted = ActivityLog::query()
            ->where('created_at', '<', $cutoff)
            ->delete();

        $this->info("Activity Log reset: {$deleted} record(s) older than {$days} day(s) removed.");

        return self::SUCCESS;
    }
}
