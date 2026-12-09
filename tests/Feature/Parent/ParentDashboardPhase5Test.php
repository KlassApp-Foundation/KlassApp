<?php

namespace Tests\Feature\Parent;

use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Academics\Exam;
use App\Models\Academics\ExamType;
use App\Models\Academics\Marks;
use App\Models\FeesCategories;
use App\Models\School;
use App\Models\Section;
use App\Models\Standard;
use App\Models\StandardLink;
use App\Models\StudentAcademic;
use App\Models\Subject;
use App\Models\User;
use App\Models\Userprofile;
use App\Services\ParentLinkService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ParentDashboardPhase5Test extends TestCase
{
    use RefreshDatabase;

    private School $schoolA;

    private School $schoolB;

    private User $parent;

    private User $studentA;

    private User $studentB;

    private StandardLink $linkA;

    private StandardLink $linkB;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('usergroups')->insert([
            ['id' => 5, 'name' => 'teacher', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 6, 'name' => 'student', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 7, 'name' => 'parent', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->schoolA = School::create(['name' => 'Alpha Primary', 'email' => 'alpha@test.sch.ug', 'status' => 1]);
        $this->schoolB = School::create(['name' => 'Beta Senior', 'email' => 'beta@test.sch.ug', 'status' => 1]);

        $this->linkA = $this->createStandardLink($this->schoolA, 'P.1');
        $this->linkB = $this->createStandardLink($this->schoolB, 'S.1');

        $this->studentA = $this->createStudent($this->schoolA, $this->linkA, 'Child Alpha');
        $this->studentB = $this->createStudent($this->schoolB, $this->linkB, 'Child Beta');

        app(ParentLinkService::class)->linkByStudentId('+256700555001', $this->studentA->id, 'Dash Parent');
        app(ParentLinkService::class)->linkByStudentId('+256700555001', $this->studentB->id, 'Dash Parent');

        // Resolve the parent through the LINK, never by usergroup alone — the demo-seeding
        // migration (2026_09_22_010000) puts demo usergroup-7 parents in the DB on every
        // fresh migrate, and firstOrFail() grabbed one of those instead of this test's
        // linked parent, so the dashboard legitimately rendered the empty state.
        $linkedParentId = (int) DB::table('student_parent_links')
            ->where('student_id', $this->studentA->id)
            ->value('parent_id');
        $this->parent = User::findOrFail($linkedParentId);
        $this->parent->update([
            'email' => 'parent.dash@test.sch.ug',
            'password' => bcrypt('dash-pass-123'),
            'status' => 'active',
        ]);

        Userprofile::firstOrCreate(
            ['user_id' => $this->parent->id],
            [
                'usergroup_id' => 7,
                'school_id' => null,
                'firstname' => 'Dash',
                'lastname' => 'Parent',
                'status' => 'active',
            ]
        );

        FeesCategories::create([
            'school_id' => $this->schoolA->id,
            'standard_id' => $this->linkA->standard_id,
            'name' => 'Alpha-Only Tuition',
            'amount' => 450000,
        ]);

        FeesCategories::create([
            'school_id' => $this->schoolB->id,
            'standard_id' => $this->linkB->standard_id,
            'name' => 'Beta-Only Tuition',
            'amount' => 650000,
        ]);

        $this->seedExamMarkForStudent($this->schoolB, $this->linkB, $this->studentB, 'Beta Maths', 88);
    }

    public function test_dashboard_shows_empty_state_when_no_children_linked(): void
    {
        $lonely = User::factory()->create([
            'school_id' => null,
            'usergroup_id' => 7,
            'status' => 'active',
            'email' => 'lonely.parent@test.sch.ug',
            'password' => bcrypt('lonely-pass'),
        ]);

        Userprofile::create([
            'user_id' => $lonely->id,
            'usergroup_id' => 7,
            'school_id' => null,
            'firstname' => 'Lonely',
            'lastname' => 'Parent',
            'status' => 'active',
        ]);

        $this->actingAs($lonely)
            ->get(route('parent.dashboard'))
            ->assertOk()
            ->assertSee('No children are linked to your account. Contact the school office to link a student.')
            ->assertSee('parent-empty-children', false)
            ->assertDontSee('Alpha-Only Tuition')
            ->assertDontSee('Beta-Only Tuition');
    }

    public function test_dashboard_groups_children_by_school_and_shows_selected_child_results(): void
    {
        $response = $this->actingAs($this->parent)
            ->get(route('parent.dashboard', ['child' => $this->studentB->id]));

        $response->assertOk();
        $response->assertSee('Alpha Primary');
        $response->assertSee('Beta Senior');
        $response->assertSee('Child Alpha');
        $response->assertSee('Child Beta');
        // Home shows the released sitting only: Mid Term total 88 of 100, no fee figures (board D4-PA).
        $response->assertSeeInOrder(['data-testid="kpi-total"', 'Mid Term total', '88', 'of 100'], false);
        $response->assertSeeInOrder(['data-testid="kpi-aggregate"', '1 subject'], false);
        $response->assertSeeInOrder(['data-testid="kpi-reports"', '1', 'this term'], false);
        $response->assertDontSee('Alpha-Only Tuition');
        $response->assertDontSee('650,000');
        $response->assertDontSee('BETA MATHS');

        $this->actingAs($this->parent)
            ->get(route('parent.children.grades', $this->studentB->id))
            ->assertOk()
            ->assertSee('BETA MATHS')
            ->assertSee('88')
            ->assertDontSee('Alpha-Only Tuition');

        $this->actingAs($this->parent)
            ->get(route('parent.children.fees', $this->studentB->id))
            ->assertOk()
            ->assertSee('Beta-Only Tuition')
            ->assertDontSee('Alpha-Only Tuition');
    }

    public function test_dashboard_defaults_to_first_child_and_rejects_unlinked_child_param(): void
    {
        $stranger = User::factory()->create([
            'school_id' => $this->schoolA->id,
            'usergroup_id' => 6,
            'name' => 'Stranger Kid',
        ]);

        $this->actingAs($this->parent)
            ->get(route('parent.dashboard', ['child' => $stranger->id]))
            ->assertOk()
            ->assertSeeInOrder(['data-testid="learner-card"', 'Child Alpha'], false)
            ->assertSee(route('parent.children.report', $this->studentA->id), false)
            ->assertDontSee(route('parent.children.report', $stranger->id), false)
            ->assertDontSee('Stranger Kid');
    }

    public function test_dashboard_shows_empty_grades_message_when_none_published(): void
    {
        $this->actingAs($this->parent)
            ->get(route('parent.dashboard', ['child' => $this->studentA->id]))
            ->assertOk()
            ->assertSee('Nothing yet this term. Figures appear after the first results.')
            ->assertDontSee('data-testid="dashboard-error"', false)
            ->assertDontSee('Beta-Only Tuition');
    }

    public function test_home_shows_the_release_date_and_only_notices_and_events_for_the_family(): void
    {
        $this->travelTo(now()->setTime(12, 0));
        \App\Models\MarksRelease::query()->where('school_id', $this->schoolB->id)->update(['released_at' => now()->subDays(2)]);
        $year = AcademicYear::where('school_id', $this->schoolB->id)->first();
        $notice = fn (string $title, string $type, ?int $link, int $status = 1) => \App\Models\NoticeBoard::create([
            'school_id' => $this->schoolB->id, 'academic_year_id' => $year->id, 'standardLink_id' => $link, 'type' => $type,
            'title' => $title, 'publish_date' => now()->subDay(), 'expire_date' => now()->addWeek(), 'description' => 'x', 'status' => $status,
        ]);
        $notice('Whole School Notice', 'school', null);
        $notice('Own Class Notice', 'class', $this->linkB->id);
        $notice('Other Class Notice', 'class', $this->linkA->id);
        $notice('Staff Only Notice', 'teacher', null);
        $notice('Hidden Draft Notice', 'school', null, 0);
        $event = fn (string $title, ?int $examId) => \App\Models\Events::create([
            'school_id' => $this->schoolB->id, 'academic_year_id' => $year->id, 'standard_id' => null, 'select_type' => 'all',
            'title' => $title, 'category' => 'event', 'start_date' => now()->addDays(3), 'end_date' => now()->addDays(3),
            'status' => 'active', 'exam_id' => $examId, 'batch' => 'b1', 'color' => '#1E6FD9', 'created_by' => $this->parent->id,
        ]);
        $event('Visitation Day', null);
        $event('Marks Due For Staff', (int) Exam::where('school_id', $this->schoolB->id)->value('id'));

        $this->actingAs($this->parent)
            ->get(route('parent.dashboard', ['child' => $this->studentB->id]))
            ->assertOk()
            ->assertViewHas('figures', fn (array $figures) => $figures['latest']['releasedAt']->isSameDay(now()->subDays(2)))
            ->assertSee('Whole School Notice')
            ->assertSee('Own Class Notice')
            ->assertSee('Visitation Day')
            ->assertDontSee('Other Class Notice')
            ->assertDontSee('Staff Only Notice')
            ->assertDontSee('Hidden Draft Notice')
            ->assertDontSee('Marks Due For Staff');
    }

    public function test_children_page_also_groups_by_school(): void
    {
        $this->actingAs($this->parent)
            ->get(route('parent.children'))
            ->assertOk()
            ->assertSee('Alpha Primary')
            ->assertSee('Beta Senior')
            ->assertSee('Child Alpha')
            ->assertSee('Child Beta');
    }

    private function createStandardLink(School $school, string $sectionName): StandardLink
    {
        $ay = AcademicYear::create([
            'school_id' => $school->id,
            'name' => '2026',
            'description' => 'Current Academic Year',
            'start_date' => '2026-01-01 00:00:00',
            'end_date' => '2026-12-31 23:59:59',
            'status' => 1,
        ]);

        $standard = Standard::create(['school_id' => $school->id, 'name' => 'Primary', 'order' => 1]);
        $section = Section::create(['school_id' => $school->id, 'name' => $sectionName]);

        return StandardLink::create([
            'school_id' => $school->id,
            'standard_id' => $standard->id,
            'section_id' => $section->id,
            'academic_year_id' => $ay->id,
        ]);
    }

    private function createStudent(School $school, StandardLink $link, string $name): User
    {
        $student = User::factory()->create([
            'school_id' => $school->id,
            'usergroup_id' => 6,
            'name' => $name,
        ]);

        StudentAcademic::create([
            'school_id' => $school->id,
            'academic_year_id' => $link->academic_year_id,
            'user_id' => $student->id,
            'standardLink_id' => $link->id,
        ]);

        return $student;
    }

    private function seedExamMarkForStudent(
        School $school,
        StandardLink $standardLink,
        User $student,
        string $subjectName,
        int $score,
    ): void {
        $ay = AcademicYear::where('school_id', $school->id)->first();
        $term = AcademicTerm::create([
            'school_id' => $school->id,
            'academic_year_id' => $ay->id,
            'name' => 'Term I',
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-04-30',
            'status' => 'current',
        ]);

        $subject = Subject::create([
            'school_id' => $school->id,
            'academic_year_id' => $ay->id,
            'standard_id' => $standardLink->standard_id,
            'section_id' => $standardLink->section_id,
            'name' => $subjectName,
            'type' => 'core',
            'status' => 1,
        ]);

        $examType = ExamType::create([
            'name' => 'Mid Term',
            'code' => 'MID',
            'contributes_to_report_total' => true,
        ]);

        $teacher = User::factory()->create([
            'school_id' => $school->id,
            'usergroup_id' => 5,
        ]);

        $exam = Exam::create([
            'school_id' => $school->id,
            'standard_id' => $standardLink->standard_id,
            'section_id' => $standardLink->section_id,
            'academic_year_id' => $ay->id,
            'academic_term_id' => $term->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'exam_type_id' => $examType->id,
            'status' => 'done',
        ]);

        Marks::create([
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'section_id' => $standardLink->section_id,
            'exam_id' => $exam->id,
            'teacher_id' => $teacher->id,
            'school_id' => $school->id,
            'marks' => $score,
            'grade' => 'D1',
        ]);

        \Tests\Support\ReleasedExam::release($exam, 'class', $standardLink->id);
    }
}
