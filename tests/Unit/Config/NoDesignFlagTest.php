<?php

namespace Tests\Unit\Config;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Design adoption does not use feature flags (owner decision, 2026-12-03; AGENTS rule 51).
 * Neither the retired DASHBOARD_V2_ENABLED nor the short-lived DASHBOARD_LEDGER_ENABLED may come back,
 * in code or in the deploy checklist.
 */
class NoDesignFlagTest extends TestCase
{
    private const RETIRED = ['DASHBOARD_V2_ENABLED', 'DASHBOARD_LEDGER_ENABLED'];

    #[Test]
    public function no_code_reads_a_design_flag(): void
    {
        $this->assertNull(config('dashboard.v2_enabled'));
        $this->assertNull(config('dashboard.ledger_enabled'));

        foreach (['app', 'config', 'resources/views', 'routes'] as $dir) {
            $finder = (new \Symfony\Component\Finder\Finder())->files()->in(base_path($dir))->name('*.php');
            foreach ($finder as $file) {
                foreach (self::RETIRED as $name) {
                    $this->assertStringNotContainsString(
                        $name,
                        $file->getContents(),
                        $file->getRelativePathname().' mentions the retired '.$name.' flag.'
                    );
                }
            }
        }
    }

    #[Test]
    public function the_deploy_checklist_lists_no_design_flag_as_a_setting(): void
    {
        $checklist = (string) file_get_contents(base_path('docs/ops/production-deploy-checklist.md'));

        foreach (self::RETIRED as $name) {
            $this->assertStringNotContainsString('| `'.$name.'` |', $checklist);
        }
    }
}
