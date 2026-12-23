<?php

namespace App\Console\Commands;

use App\Support\StorageCleanup;
use Illuminate\Console\Command;

class StorageCleanupCommand extends Command
{
    protected $signature = 'storage:cleanup {--force : Run even if the 24h window has not elapsed}';

    protected $description = 'Auto-clean safe storage junk (chrome temps, cache, views, logs). Runs at most once per 24 hours unless --force.';

    public function handle(StorageCleanup $cleanup): int
    {
        $result = $cleanup->autoCleanIfDue(force: (bool) $this->option('force'));

        if ($result === null) {
            $this->info('Skipped — last auto-clean was within 24 hours.');

            return self::SUCCESS;
        }

        if ($result['freed'] <= 0) {
            $this->info('Nothing to clean.');

            return self::SUCCESS;
        }

        $this->info('Freed '.$cleanup->formatBytes($result['freed']).': '.implode(', ', $result['cleared']));

        return self::SUCCESS;
    }
}
