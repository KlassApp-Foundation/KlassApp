<?php

/**
 * SPDX-License-Identifier: MIT
 */

namespace Tests\Feature\Dashboard;

use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Academics\Exam;
use App\Models\Academics\ExamMarksSubmission;
use App\Models\Academics\Marks;
use App\Models\School;
use App\Models\Section;
use App\Models\Standard;
use App\Models\StandardLink;
use App\Models\StudentAcademic;
use App\Models\Subject;
use App\Models\User;
use App\Services\Dashboard\SchoolDashboardFigures;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Every head teacher dashboard figure equals the records it is counted from: submissions for the
 * results groups, student_academics for learners, standards_link for class teachers, users for
 * parents. Stream A has four subjects (two approved, one waiting, one being entered); stream B has
 * two subjects with nothing entered and no class teacher.
 */
class SchoolDashboardFiguresTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $admin;

    private User $teacher;

    private AcademicYear $year;

    private AcademicTerm $term;

    private Standard $standard;

    private int $typeId;

    /** @var array<string, array{section: Section, link: StandardLink}> */
    private array $streams = [];

    /** @var array<string, Exam> */
    private array $exams = [];

    /** @var list<User> stream A learners */
    private array $learnersA = [];

    protected function setUp(): void
    {
        parent::setUp();
        DB::table('usergroups')->upsert([
            ['id' => 3, 'name' => 'schooladmin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 5, 'name' => 'teacher', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 6, 'name' => 'student', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 7, 'name' => 'parent', 'created_at' => now(), 'updated_at' => now()],
        ], 'id');
        $this->build();
    }

    public function test_results_groups_add_up_and_match_the_submissions(): void
    {
        $f = app(SchoolDashboardFigures::class)->forSchool($this->school->id);

        $this->assertSame('Mid Term', $f['sitting']?->name);
        $this->assertSame(['approved' => 2, 'waiting' => 1, 'entering' => 1, 'none' => 2, 'total' => 6], $f['results']);

        $examIds = collect($this->exams)->pluck('id')->all();
        $this->assertSame($f['results']['approved'], ExamMarksSubmission::query()->whereIn('exam_id', $examIds)->where('approval_status', 'approved')->count());
        $this->assertSame($f['results']['waiting'], ExamMarksSubmission::query()->whereIn('exam_id', $examIds)->where('approval_status', 'pending')->count());
        $this->assertSame(count($examIds), $f['results']['total']);
        $this->assertSame(app(\App\Services\Marks\MarksSubmissionService::class)->pendingCount($this->school->id), $f['waitingForApproval']);
        $this->assertSame(1, $f['waitingForApproval']);
    }

    public function test_learners_streams_and_class_teachers_match_the_records(): void
    {
        $f = app(SchoolDashboardFigures::class)->forSchool($this->school->id);

        // Three active learners in A, one in B; the inactive learner and the other school's learner do not count.
        $this->assertSame(4, $f['learners']);
        $this->assertSame(2, $f['streams']);
        $this->assertSame([['stream' => 'Primary Four B', 'learners' => 1]], $f['noClassTeacher']);
        $this->assertSame(['Primary Four B'], $f['noResultStreams']);
        $this->assertSame(['subject' => 'Science', 'stream' => 'Primary Four A'], array_slice($f['oldestWaiting'], 0, 2));
        $this->assertSame(1, $f['parentsWithoutPhone']);
    }

    public function test_below_55_counts_a_dash_or_missing_mark_as_zero_over_approved_subjects_only(): void
    {
        $f = app(SchoolDashboardFigures::class)->forSchool($this->school->id);

        // Learner 1: (80 + 70) / 2 = 75. Learner 2: (50 + dash) / 2 = 25. Learner 3: no marks row = 0.
        // The waiting and being-entered subjects (all 100s) do not lift anyone.
        $this->assertSame([['stream' => 'Primary Four A', 'count' => 2]], $f['lowAverages']);
    }

    public function test_the_dashboard_shows_the_same_figures(): void
    {
        $html = $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/data-testid="kpi-learners"[\s\S]*?<p class="ka-kpi__value">4<\/p>\s*<p class="ka-kpi__context">in 2 streams, /', $html);
        $this->assertMatchesRegularExpression('/data-testid="kpi-results-approved"[\s\S]*?<p class="ka-kpi__value">2<\/p>\s*<p class="ka-kpi__context">of 6 subject results, Mid Term<\/p>/', $html);
        $this->assertMatchesRegularExpression('/data-testid="kpi-waiting"[\s\S]*?<p class="ka-kpi__value">1<\/p>\s*<p class="ka-kpi__context">Science, Primary Four A<\/p>/', $html);
        $this->assertMatchesRegularExpression('/data-testid="kpi-no-class-teacher"[\s\S]*?<p class="ka-kpi__value">1<\/p>/', $html);
        foreach (['approved' => 2, 'waiting' => 1, 'entering' => 1, 'none' => 2] as $key => $n) {
            $this->assertStringContainsString('data-testid="legend-'.$key.'">'.$n.'</b>', $html);
        }
        $this->assertSame(4, substr_count($html, 'data-testid="attention-item"'));
        $this->assertSame(1, substr_count($html, '<h1'));
    }

    public function test_needs_attention_groups_more_than_three_empty_streams_into_one_item(): void
    {
        foreach (['C', 'D', 'E'] as $key) {
            $section = Section::create(['school_id' => $this->school->id, 'name' => 'Primary Four '.$key, 'status' => 1]);
            StandardLink::create(['school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'standard_id' => $this->standard->id, 'section_id' => $section->id, 'class_teacher_id' => $this->teacher->id, 'status' => 1]);
            $subject = Subject::create(['school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'standard_id' => $this->standard->id, 'section_id' => $section->id, 'name' => 'Mathematics', 'type' => 'core', 'status' => 1]);
            Exam::withoutEvents(fn () => Exam::create([
                'school_id' => $this->school->id, 'standard_id' => $this->standard->id, 'section_id' => $section->id,
                'subject_id' => $subject->id, 'teacher_id' => $this->teacher->id, 'exam_type_id' => $this->typeId,
                'academic_term_id' => $this->term->id, 'academic_year_id' => $this->year->id, 'scheduled_at' => '2026-11-20 09:00:00',
            ]));
        }

        $html = $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk()->getContent();

        $this->assertStringContainsString('4 streams have no results this term', $html);
        $this->assertStringContainsString('Primary Four B, Primary Four C, Primary Four D and 1 more.', $html);
        $this->assertStringNotContainsString('Primary Four E has no results this term', $html);
    }

    public function test_the_head_teacher_dashboard_shows_the_same_figures(): void
    {
        DB::table('usergroups')->upsert([['id' => 4, 'name' => 'subadmin', 'created_at' => now(), 'updated_at' => now()]], 'id');
        $head = User::factory()->create(['school_id' => $this->school->id, 'usergroup_id' => 4, 'status' => 'active', 'email_verified' => 1]);

        $html = $this->actingAs($head)->get('/subadmin/dashboard')->assertOk()->getContent();
        $this->assertStringContainsString('data-testid="head-teacher-dashboard"', $html);
        foreach (['approved' => 2, 'waiting' => 1, 'entering' => 1, 'none' => 2] as $key => $n) {
            $this->assertStringContainsString('data-testid="legend-'.$key.'">'.$n.'</b>', $html);
        }
        $this->assertMatchesRegularExpression('/data-testid="kpi-learners"[\s\S]*?<p class="ka-kpi__value">4<\/p>/', $html);
        // Board D1-HT has no year picker: the dashboard always shows the current year.
        $this->assertStringNotContainsString('data-testid="dashboard-ay-selector"', $html);
    }

    private function build(): void
    {
        $this->school = School::create(['name' => 'Figures School', 'slug' => 'figures-'.uniqid(), 'email' => uniqid().'@figures.test', 'phone' => '0770000001', 'status' => 1]);
        $this->admin = User::factory()->create(['school_id' => $this->school->id, 'usergroup_id' => 3, 'status' => 'active', 'email_verified' => 1]);
        $this->teacher = User::factory()->create(['school_id' => $this->school->id, 'usergroup_id' => 5, 'status' => 'active']);
        $this->year = AcademicYear::create(['school_id' => $this->school->id, 'name' => '2026', 'description' => 'y', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 1]);
        Cache::forget('academic_year_for_school_'.$this->school->id);
        $this->term = AcademicTerm::create(['school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'name' => 'Term 2', 'status' => 'current', 'starts_on' => '2026-05-01', 'ends_on' => '2026-12-20']);
        $this->standard = Standard::create(['school_id' => $this->school->id, 'name' => 'primary', 'order' => 1, 'status' => 1]);
        $this->typeId = DB::table('exam_types')->insertGetId(['name' => 'Mid Term', 'code' => 'MT'.substr(uniqid(), -4), 'created_at' => now(), 'updated_at' => now()]);

        foreach (['A' => $this->teacher->id, 'B' => null] as $key => $classTeacher) {
            $section = Section::create(['school_id' => $this->school->id, 'name' => 'Primary Four '.$key, 'status' => 1]);
            $link = StandardLink::create(['school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'standard_id' => $this->standard->id, 'section_id' => $section->id, 'class_teacher_id' => $classTeacher, 'status' => 1]);
            $this->streams[$key] = ['section' => $section, 'link' => $link];
        }

        foreach ([['A', 'Mathematics'], ['A', 'English'], ['A', 'Science'], ['A', 'Social Studies'], ['B', 'Mathematics'], ['B', 'English']] as [$key, $name]) {
            $section = $this->streams[$key]['section'];
            $subject = Subject::create(['school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'standard_id' => $this->standard->id, 'section_id' => $section->id, 'name' => $name, 'type' => 'core', 'status' => 1]);
            $this->exams[$key.' '.$name] = Exam::withoutEvents(fn () => Exam::create([
                'school_id' => $this->school->id, 'standard_id' => $this->standard->id, 'section_id' => $section->id,
                'subject_id' => $subject->id, 'teacher_id' => $this->teacher->id, 'exam_type_id' => $this->typeId,
                'academic_term_id' => $this->term->id, 'academic_year_id' => $this->year->id, 'scheduled_at' => '2026-11-20 09:00:00',
            ]));
        }

        foreach ([1, 2, 3] as $i) {
            $this->learnersA[] = $this->learner('A');
        }
        $this->learner('B');
        $this->learner('A', 'inactive');
        $other = School::create(['name' => 'Other School', 'slug' => 'other-'.uniqid(), 'email' => uniqid().'@other.test', 'phone' => '0770000002', 'status' => 1]);
        User::factory()->create(['school_id' => $other->id, 'usergroup_id' => 7, 'status' => 'active', 'mobile_no' => null]);

        $this->submit('A Mathematics', 'approved', '2026-11-25 09:00:00');
        $this->submit('A English', 'approved', '2026-11-25 10:00:00');
        $this->submit('A Science', 'pending', '2026-12-01 09:00:00');
        [$one, $two] = $this->learnersA;
        $this->mark('A Mathematics', $one, 80);
        $this->mark('A English', $one, 70);
        $this->mark('A Mathematics', $two, 50);
        $this->mark('A English', $two, '-');
        foreach ($this->learnersA as $learner) {
            $this->mark('A Science', $learner, 100);
            $this->mark('A Social Studies', $learner, 100);
        }

        User::factory()->create(['school_id' => $this->school->id, 'usergroup_id' => 7, 'status' => 'active', 'mobile_no' => '']);
        User::factory()->create(['school_id' => $this->school->id, 'usergroup_id' => 7, 'status' => 'active', 'mobile_no' => '256700000009']);
        User::factory()->create(['school_id' => $this->school->id, 'usergroup_id' => 7, 'status' => 'inactive', 'mobile_no' => null]);
    }

    private function learner(string $stream, string $status = 'active'): User
    {
        $user = User::factory()->create(['school_id' => $this->school->id, 'usergroup_id' => 6, 'status' => $status]);
        StudentAcademic::create(['school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'user_id' => $user->id, 'standardLink_id' => $this->streams[$stream]['link']->id]);

        return $user;
    }

    private function submit(string $exam, string $approval, string $at): void
    {
        $e = $this->exams[$exam];
        ExamMarksSubmission::create([
            'school_id' => $this->school->id, 'exam_id' => $e->id, 'class_id' => $e->section_id, 'subject_id' => $e->subject_id,
            'teacher_id' => $this->teacher->id, 'status' => $approval === 'approved' ? 'locked' : 'submitted',
            'approval_status' => $approval, 'submitted_at' => $at, 'approved_at' => $approval === 'approved' ? $at : null,
        ]);
    }

    private function mark(string $exam, User $learner, int|string $value): void
    {
        $e = $this->exams[$exam];
        Marks::create([
            'student_id' => $learner->id, 'exam_id' => $e->id, 'school_id' => $this->school->id, 'subject_id' => $e->subject_id,
            'teacher_id' => $this->teacher->id, 'section_id' => $e->section_id, 'marks' => $value, 'grade' => '',
        ]);
    }
}
