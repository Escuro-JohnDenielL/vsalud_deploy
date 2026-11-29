<?php

namespace App\Console\Commands;

use App\Models\ConsentRecord;
use Illuminate\Console\Command;

/**
 * Deletes consent records whose retention period (config
 * villasalud.consent_retention_months) has ended.
 *
 * Not registered in the lazy scheduler on purpose: retention says how long the
 * evidence may be kept, and when to run the sweep is a records decision.
 */
class PruneConsentRecords extends Command
{
    protected $signature = 'consent:prune';

    protected $description = 'Delete consent records whose retention period has ended';

    public function handle(): int
    {
        $deleted = ConsentRecord::pruneExpired();

        $this->info("Deleted {$deleted} expired consent record(s).");

        return self::SUCCESS;
    }
}
