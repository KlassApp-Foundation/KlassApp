<?php

namespace Tests\Feature\Teacher;

use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Academics\Exam;
use App\Models\Country;
use App\Models\Homework;
use App\Models\School;
use App\Models\Section;
use App\Models\Standard;
use App\Models\StandardLink;
use App\Models\StudentAcademic;
use App\Models\Subject;
use App\Models\User;
use App\Models\Userprofile;
use App\Services\Dashboard\TeacherDashboardFigures;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;
    private School $school;
    private AcademicYear $academicYear;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        DB::table('usergroups')->insert([
            ['id' => 3, 'name' => 'schooladmin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 5, 'name' => 'teacher', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 6, 'name' => 'student', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 7, 'name' => 'parent', 'created_at' => now(), 'updated_at' => now()],
        ]);

        Country::create([
            'name' => 'Uganda',
            'short_name' => 'UG',
            'status' => 1,
            'order' => 1,
        ]);

        $this->school = School::create([
            'name' => 'Teacher Dashboard School',
            'email' => 'teacher-dash@test.sch.ug',
            'phone' => '0700000777',
            'slug' => 'teacher-dashboard-school',
            'status' => 1,
            'curriculum' => null,
            'toshi_enabled' => 1,
        ]);

        $this->academicYear = AcademicYear::create([
            'school_id' => $this->school->id,
            'name' => (string) now()->year,
            'description' => 'AY',
            'start_date' => now()->startOfYear()->toDateString(),
            'end_date' => now()->endOfYear()->toDateString(),
            'status' => 1,
        ]);

        $this->teacher = User::create([
            'school_id' => $this->school->id,
            'usergroup_id' => 5,
            'name' => 'Test Teacher',
            'email' => 'teacher@teacher-dash.sch.ug',
            'password' => bcrypt('password'),
            'status' => 'active',
            'email_verified' => 1,
        ]);

        Userprofile::create([
            'school_id' => $this->school->id,
            'user_id' => $this->teacher->id,
            'usergroup_id' => 5,
            'firstname' => 'Test',
            'lastname' => 'Teacher',
        ]);
    }

    public function test_dashboard_page_loads(): void
    {
        $response = $this->actingAs($this->teacher)->get('/teacher/dashboard');

        $response->assertStatus(200);
        $response->assertSee('data-testid="teacher-dashboard"', false);
        $response->assertSee('data-testid="dashboard-sidebar-footer"', false);
    }



    public function test_a_teacher_with_no_classes_sees_the_empty_dashboard(): void
    {
        $html = $this->actingAs($this->teacher)->get('/teacher/dashboard')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('>Dashboard</h1>', $html);
        $this->assertSame(4, substr_count($html, 'aria-label="No figure"'));
        $this->assertStringContainsString('Nothing yet this term. Figures appear after the first results.', $html);
        $this->assertStringContainsString('Nothing needs attention.', $html);
    }

    public function test_sheets_to_submit_counts_open_sheets_this_person_marks(): void
    {
        $standard = Standard::create([
            'school_id' => $this->school->id, 'name' => 'primary', 'order' => 1, 'status' => 1,
        ]);
        $section = Section::create([
            'school_id' => $this->school->id, 'name' => 'P.4', 'status' => 1,
        ]);
        $term = AcademicTerm::create([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->academicYear->id,
            'name' => 'Term 1',
            'status' => 'current',
            'starts_on' => now()->startOfYear()->toDateString(),
            'ends_on' => now()->startOfYear()->addMonths(3)->toDateString(),
        ]);
        $subject = Subject::create([
            'school_id' => $this->school->id,
            'standard_id' => $standard->id,
            'section_id' => $section->id,
            'academic_year_id' => $this->academicYear->id,
            'name' => 'Mathematics',
            'type' => 'core',
            'status' => 1,
        ]);
        DB::table('exam_types')->insert([
            'id' => 1, 'name' => 'Mid Term', 'code' => 'MID', 'contributes_to_report_total' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        Exam::create([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->academicYear->id,
            'academic_term_id' => $term->id,
            'standard_id' => $standard->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'teacher_id' => $this->teacher->id,
            'exam_type_id' => 1,
            'status' => 'undone',
        ]);

        // The board lists the exams of the classes this teacher belongs to, so give them the class.
        $link = StandardLink::create([
            'school_id' => $this->school->id, 'academic_year_id' => $this->academicYear->id,
            'standard_id' => $standard->id, 'section_id' => $section->id, 'status' => 1,
        ]);
        \App\Models\Teacherlink::create([
            'school_id' => $this->school->id, 'academic_year_id' => $this->academicYear->id,
            'standardLink_id' => $link->id, 'subject_id' => $subject->id, 'teacher_id' => $this->teacher->id,
        ]);

        $html = $this->actingAs($this->teacher)->get('/teacher/dashboard')->assertOk()->getContent();
        $figures = app(TeacherDashboardFigures::class)->forTeacher($this->teacher);

        $this->assertCount(1, $figures['sheets']);
        $this->assertMatchesRegularExpression('/data-testid="kpi-sheets-to-submit"[\s\S]*?<p class="ka-kpi__value">1<\/p>\s*<p class="ka-kpi__context">Mathematics, P.4<\/p>/', $html);
    }













    public function test_dashboard_scopes_data_by_school(): void
    {
        $otherSchool = School::create([
            'name' => 'Other School',
            'email' => 'other@test.sch.ug',
            'phone' => '0700000888',
            'slug' => 'other-school',
            'status' => 1,
        ]);

        $otherTeacher = User::create([
            'school_id' => $otherSchool->id,
            'usergroup_id' => 5,
            'name' => 'Other Teacher',
            'email' => 'other@other.sch.ug',
            'password' => bcrypt('password'),
            'status' => 'active',
            'email_verified' => 1,
        ]);

        $response = $this->actingAs($this->teacher)->get('/teacher/dashboard');

        $response->assertStatus(200);
        $response->assertDontSee($otherTeacher->name);
    }

    public function test_dashboard_requires_authentication(): void
    {
        $response = $this->get('/teacher/dashboard');

        $response->assertRedirect('/login');
    }

    public function test_dashboard_renders_with_homework_due_within_week(): void
    {
        $standard = Standard::create([
            'school_id' => $this->school->id,
            'name' => 'primary_lower',
            'order' => 1,
            'status' => '1',
        ]);

        $section = Section::create([
            'school_id' => $this->school->id,
            'name' => 'P.3 Dash',
            'status' => 1,
        ]);

        $stream = StandardLink::create([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->academicYear->id,
            'standard_id' => $standard->id,
            'section_id' => $section->id,
            'class_teacher_id' => $this->teacher->id,
            'status' => '1',
        ]);

        $subject = Subject::create([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->academicYear->id,
            'standard_id' => $standard->id,
            'section_id' => $section->id,
            'name' => 'Deadline Subject',
            'code' => 'DS-1',
            'type' => 'core',
        ]);

        Homework::create([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->academicYear->id,
            'standardLink_id' => $stream->id,
            'subject_id' => $subject->id,
            'description' => 'Deadline window homework',
            'date' => now()->addDay()->toDateString(),
            'created_by' => $this->teacher->id,
        ]);

        $response = $this->actingAs($this->teacher)->get('/teacher/dashboard');

        $response->assertStatus(200);
        $response->assertSee('data-testid="kpi-subjects-approved"', false);
        $response->assertSee('P.3 Dash');
        $response->assertDontSee('Deadline window homework');
    }

}
