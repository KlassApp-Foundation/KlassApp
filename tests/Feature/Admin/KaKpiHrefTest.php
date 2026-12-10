<?php

namespace Tests\Feature\Admin;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/**
 * The KPI card must emit a real href — never a Blade-escaped quote wrapper that
 * browsers resolve as /admin/%22https:…%22 (404).
 */
class KaKpiHrefTest extends TestCase
{
    public function test_linked_kpi_renders_unescaped_href(): void
    {
        $url = 'https://example.test/admin/students';
        $html = Blade::render(
            '<x-ka-kpi label="Learners" :value="9" context="in 2 streams" :href="$link" link="View learners" />',
            ['link' => $url]
        );

        $this->assertStringContainsString('class="ka-kpi__link" href="'.$url.'"', $html);
        $this->assertStringNotContainsString('href=&quot;', $html);
        $this->assertStringNotContainsString('href="%22', $html);
        $this->assertStringContainsString('View learners', $html);
    }

    public function test_unlinked_kpi_renders_no_anchor(): void
    {
        $html = Blade::render('<x-ka-kpi label="Parents" :value="0" context="linked" />');

        $this->assertStringNotContainsString('<a ', $html);
        $this->assertStringContainsString('class="ka-kpi', $html);
    }
}
