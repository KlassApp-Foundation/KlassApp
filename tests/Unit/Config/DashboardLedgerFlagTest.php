<?php

namespace Tests\Unit\Config;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The Ledger dashboard flag (D3). The code default is false: production leaves the variable
 * unset, and the demo environment turns it on through its own environment, never by changing
 * this default. The retired DASHBOARD_V2_ENABLED flag must not come back.
 */
class DashboardLedgerFlagTest extends TestCase
{
    #[Test]
    public function the_code_default_is_off(): void
    {
        $source = (string) file_get_contents(config_path('dashboard.php'));

        $this->assertMatchesRegularExpression("/env\\('DASHBOARD_LEDGER_ENABLED',\\s*false\\)/", $source);
        $this->assertFalse((bool) config('dashboard.ledger_enabled'));
    }

    #[Test]
    public function the_retired_v2_flag_is_not_read_by_code(): void
    {
        $this->assertNull(config('dashboard.v2_enabled'));

        foreach (['app', 'config', 'resources/views', 'routes'] as $dir) {
            $finder = (new \Symfony\Component\Finder\Finder())->files()->in(base_path($dir))->name('*.php');
            foreach ($finder as $file) {
                $this->assertStringNotContainsString(
                    "env('DASHBOARD_V2_ENABLED'",
                    $file->getContents(),
                    $file->getRelativePathname() . ' reads the retired DASHBOARD_V2_ENABLED variable.'
                );
            }
        }
    }

    #[Test]
    public function the_deploy_checklist_names_the_new_flag_and_not_the_old_one_as_a_setting(): void
    {
        $checklist = (string) file_get_contents(base_path('docs/ops/production-deploy-checklist.md'));

        $this->assertStringContainsString('| `DASHBOARD_LEDGER_ENABLED` |', $checklist);
        $this->assertStringNotContainsString('| `DASHBOARD_V2_ENABLED` |', $checklist);
        $this->assertStringContainsString('Off in production', $checklist);
    }
}
