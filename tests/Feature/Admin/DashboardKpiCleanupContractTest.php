<?php

namespace Tests\Feature\Admin;

use Tests\TestCase;

class DashboardKpiCleanupContractTest extends TestCase
{
    public function test_approvals_inbox_uses_the_one_kpi_card(): void
    {
        $blade = file_get_contents(resource_path('views/admin/approvals/inbox.blade.php'));

        // The screens/approvals board has no KPI grid: a Show filter, the
        // status line and the Ledger table carry the counts instead.
        $this->assertStringContainsString('approvals-status', $blade);
        $this->assertStringContainsString('approvals-filter', $blade);
        $this->assertStringNotContainsString('approvals-kpi-grid', $blade);
        $this->assertStringNotContainsString('<x-ka-kpi', $blade);
        $this->assertStringNotContainsString('dashboard-kpi-card', $blade);
    }

    public function test_superadmin_dashboard_uses_the_one_kpi_card(): void
    {
        $blade = file_get_contents(resource_path('views/superadmin/dashboard.blade.php'));

        $this->assertStringContainsString('<x-ka-kpi', $blade);
        $this->assertStringNotContainsString('ds-kpi-', $blade);
        $this->assertStringNotContainsString('dashboard-kpi-card', $blade);
        $this->assertStringContainsString("css/ka-screen.css", file_get_contents(resource_path('views/layouts/superadmin-app.blade.php')));
    }

    public function test_eot_performance_panel_is_not_misclassified_as_kpi_card(): void
    {
        $blade = file_get_contents(resource_path('views/admin/reports/_eot-kpi-card.blade.php'));

        $this->assertStringContainsString('dashboard-chart-card', $blade);
        $this->assertStringNotContainsString('dashboard-kpi-card', $blade);
    }

    public function test_no_blade_view_still_uses_dashboard_kpi_card(): void
    {
        $hits = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(resource_path('views'))
        );

        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $contents = file_get_contents($file->getPathname());
            if (str_contains($contents, 'dashboard-kpi-card')) {
                $hits[] = str_replace(resource_path('views').DIRECTORY_SEPARATOR, '', $file->getPathname());
            }
        }

        $this->assertSame([], $hits, 'Remaining dashboard-kpi-card usages: '.implode(', ', $hits));
    }

    /** AGENTS rule 51: one KPI card. The old card, its CSS and its Toshi UI copy are gone. */
    public function test_no_view_or_stylesheet_keeps_the_old_kpi_card(): void
    {
        $this->assertFileDoesNotExist(resource_path('views/components/ds-kpi-card.blade.php'));
        foreach ([public_path('css/dashboard-refresh.css'), public_path('css/ka-screen.css'), base_path('packages/toshi-ui/resources/css/toshi-ui.css'), public_path('vendor/toshi-ui/toshi-ui.css')] as $css) {
            $this->assertStringNotContainsString('.ds-kpi-', file_get_contents($css), $css);
        }
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));
        $hits = [];
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php' && preg_match('/x-ds-kpi-card|ds-kpi-|dashboard-kpi-grid/', file_get_contents($file->getPathname()))) {
                $hits[] = $file->getFilename();
            }
        }
        $this->assertSame([], $hits);
    }
}
