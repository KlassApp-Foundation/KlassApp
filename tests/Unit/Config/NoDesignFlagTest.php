<?php

namespace Tests\Unit\Config;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Design adoption does not use feature flags (owner decision, 2026-12-03; AGENTS rule 51).
 * The retired DASHBOARD_V2_ENABLED and the short-lived DASHBOARD_LEDGER_ENABLED and LEDGER_WIRE_NAVIGATE
 * may not come back, in code or in the deploy checklist.
 */
class NoDesignFlagTest extends TestCase
{
    private const RETIRED = ['DASHBOARD_V2_ENABLED', 'DASHBOARD_LEDGER_ENABLED', 'LEDGER_WIRE_NAVIGATE'];

    #[Test]
    public function no_code_reads_a_design_flag(): void
    {
        $this->assertNull(config('dashboard.v2_enabled'));
        $this->assertNull(config('dashboard.ledger_enabled'));
        $this->assertSame([], config('dashboard'));

        foreach (['app', 'config', 'resources/views', 'routes'] as $dir) {
            $finder = (new \Symfony\Component\Finder\Finder())->files()->in(base_path($dir))->name('*.php');
            foreach ($finder as $file) {
                foreach (self::RETIRED as $name) {
                    // A comment may say the flag is gone; only reading it is forbidden.
                    $this->assertDoesNotMatchRegularExpression(
                        '/env\(\s*[\'"]'.$name.'[\'"]/',
                        $file->getContents(),
                        $file->getRelativePathname().' reads the retired '.$name.' flag.'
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
