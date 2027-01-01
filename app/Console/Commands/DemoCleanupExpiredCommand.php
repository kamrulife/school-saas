<?php

namespace App\Console\Commands;

use App\Services\DemoSchoolService;
use Illuminate\Console\Command;

class DemoCleanupExpiredCommand extends Command
{
    protected $signature = 'demo:cleanup-expired';

    protected $description = 'Clean up expired demo sandbox records created during demo admin sessions.';

    public function handle(DemoSchoolService $demoSchoolService): int
    {
        $deleted = $demoSchoolService->cleanupExpiredSessions();
        $this->info("Cleaned up {$deleted} expired demo sandbox record(s).");

        return self::SUCCESS;
    }
}
