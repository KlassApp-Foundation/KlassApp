<?php

namespace Tests\Feature\Teacher;

use App\Models\AcademicYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Support\AccountRoleFixture;
use Tests\TestCase;

/** The teacher dashboard's stat tiles are the school admin dashboard's tiles (same component, same classes). */
class TeacherDashboardKpiTilesTest extends TestCase
{
    use AccountRoleFixture;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->buildRoleFixture();
        AcademicYear::create([
            'school_id' => $this->school->id, 'name' => (string) now()->year, 'description' => 'AY', 'status' => 1,
            'start_date' => now()->startOfYear()->toDateString(), 'end_date' => now()->endOfYear()->toDateString(),
        ]);
    }

    public function test_the_teacher_home_is_the_page_8_board_not_the_five_tiles(): void
    {
        // #1283 replaces the five dv2 tiles with the page-8 board. A teacher with no class sees the empty state.
        $html = $this->actingAs($this->userFor(5))->get('/teacher/dashboard')->assertOk()->getContent();

        $this->assertStringContainsString('data-testid="teacher-dashboard"', $html);
        $this->assertStringContainsString('data-testid="teacher-empty"', $html);
        $this->assertStringContainsString('No classes yet', $html);
        $this->assertStringNotContainsString('class="dv2-kpis dv2-kpis--five"', $html);
        $this->assertStringNotContainsString('ds-kpi-card', $html, 'the old teacher-only card is gone');
    }
}
