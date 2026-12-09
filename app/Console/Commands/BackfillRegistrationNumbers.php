<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\StudentIdGeneratorService;
use Illuminate\Console\Command;

/**
 * Give every learner without a KLS number one. The KLS number lives only on
 * users.registration_number (see App\Services\Students\LearnerNumbers); a learner who has one
 * keeps it.
 */
class BackfillRegistrationNumbers extends Command
{
    protected $signature = 'students:backfill-registration-numbers
        {--dry-run : Report counts without writing}';

    protected $description = 'Give every learner without a KLS number (users.registration_number) a fresh one';

    public function handle()
    {
        $dryRun = $this->option('dry-run');

        $missing = User::where('users.usergroup_id', 6)
            ->where(fn ($q) => $q->whereNull('users.registration_number')->orWhere('users.registration_number', ''))
            ->pluck('users.id');

        $this->line("Learners with no KLS number: {$missing->count()}");

        if (! $dryRun) {
            $done = 0;
            foreach ($missing as $userId) {
                $user = User::find($userId);
                if (! $user || ! $user->school_id) {
                    continue;
                }
                StudentIdGeneratorService::ensureForStudent($user);
                $done++;
            }
            $this->info("Generated KLS numbers for {$done} learner(s).");
        }

        $already = User::where('users.usergroup_id', 6)
            ->whereNotNull('users.registration_number')
            ->where('users.registration_number', '!=', '')
            ->count();

        $this->line("Learners with a KLS number: {$already}");

        $this->info('Done.');
    }
}
