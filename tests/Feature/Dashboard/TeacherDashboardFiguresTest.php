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
use App\Models\Academics\SchoolGradingSystem;
use App\Models\School;
use App\Models\Section;
use App\Models\Standard;
use App\Models\StandardLink;
use App\Models\StudentAcademic;
use App\Models\StudentParentLink;
use App\Models\Subject;
use App\Models\User;
use App\Models\Userprofile;
use App\Services\Dashboard\TeacherDashboardFigures;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The class teacher (board D2-CT) and subject teacher (board D3-ST) dashboards on one stream. Primary
 * Four A has four subjects in the Mid Term sitting: English and Social Studies approved (taught by the
 * class teacher), Science waiting for the class teacher, Mathematics being entered by the subject
 * teacher with one mark above 100. Every figure is checked against the records it counts.
 */
class TeacherDashboardFiguresTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $classTeacher;

    private User $subjectTeacher;

    /** @var list<User> */
    private array $learners = [];

    /** @var array<string, Exam> */
    private array $exams = [];

    protected function setUp(): void
    {
        parent::setUp();
        DB::table('usergroups')->upsert([
            ['id' => 5, 'name' => 'teacher', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 6, 'name' => 'student', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 7, 'name' => 'parent', 'created_at' => now(), 'updated_at' => now()],
        ], 'id');
        $this->build();
    }

    public function test_class_teacher_figures_match_the_records(): void
    {
        $f = app(TeacherDashboardFigures::class)->forTeacher($this->classTeacher);

        $this->assertSame('class', $f['role']);
        $this->assertSame('Mid Term', $f['sitting']?->name);
        $this->assertSame(3, $f['learners']);
        $this->assertSame(['approved' => 2, 'total' => 4, 'notApproved' => ['Mathematics', 'Science']], $f['subjects']);
        $this->assertCount(1, $f['toReview']);
        $this->assertSame(['Science', 'Ana Lima'], [$f['toReview'][0]['subject'], $f['toReview'][0]['teacher']]);
        $this->assertSame(app(\App\Services\Marks\MarksSubmissionService::class)->pendingCount($this->school->id), count($f['toReview']));
        $this->assertSame([['subject' => 'Mathematics', 'teacher' => 'Ana Lima']], $f['entering']);
        $this->assertSame(['Ethan Walker'], array_column($f['parentsWithoutPhone'], 'learner'));
    }

    public function test_grade_spread_and_lowest_averages_use_approved_subjects_with_a_dash_as_zero(): void
    {
        $f = app(TeacherDashboardFigures::class)->forTeacher($this->classTeacher);

        // English (first approved subject by name): 92 D2, 60 C5, dash F9.
        $this->assertSame('English', $f['gradeSpread']['subject']);
        $bars = array_column($f['gradeSpread']['bars'], 'count', 'grade');
        $this->assertSame(['D1' => 0, 'D2' => 1, 'C3' => 0, 'C4' => 0, 'C5' => 1, 'C6' => 0, 'P7' => 0, 'P8' => 0, 'F9' => 1], $bars);

        // English and Social Studies: Maria (92 + 80) / 2 = 86, Lucas (60 + 50) / 2 = 55, Ethan (dash + 40) / 2 = 20.
        $this->assertSame([['Ethan Walker', 20], ['Lucas Moreau', 55], ['Maria Lopez', 86]], array_map(fn ($r) => [$r['name'], $r['average']], $f['lowest']));
    }

    public function test_subject_teacher_figures_use_the_marks_sheet_counts(): void
    {
        $f = app(TeacherDashboardFigures::class)->forTeacher($this->subjectTeacher);

        $this->assertSame('subject', $f['role']);
        $this->assertCount(1, $f['sheets']);
        $sheet = $f['sheets'][0];
        $this->assertSame('Mathematics', $sheet['subject']);
        $this->assertSame(2, $sheet['count']['saved']);
        $this->assertSame(1, $sheet['count']['above_100']);
        $this->assertSame(['name' => 'Lucas Moreau', 'value' => '157', 'count' => 1], $sheet['above']);
        $this->assertSame([['Science', 'Daniel Otieno']], array_map(fn ($w) => [$w['subject'], $w['classTeacher']], $f['waiting']));
        $this->assertSame(0, $f['approved']);
        $this->assertSame(2, $f['ownSubjects']);
        $this->assertSame(3, $f['learners']);
        $this->assertSame(1, $f['streams']);
    }

    public function test_the_class_teacher_dashboard_shows_the_figures(): void
    {
        $html = $this->actingAs($this->classTeacher)->get('/teacher/dashboard')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertMatchesRegularExpression('/data-testid="kpi-learners"[\s\S]*?<p class="ka-kpi__value">3<\/p>\s*<p class="ka-kpi__context">Primary Four A<\/p>/', $html);
        $this->assertMatchesRegularExpression('/data-testid="kpi-subjects-approved"[\s\S]*?<p class="ka-kpi__value">2<\/p>\s*<p class="ka-kpi__context">of 4, Mid Term<\/p>[\s\S]*?Mathematics and Science not yet/', $html);
        $this->assertMatchesRegularExpression('/data-testid="kpi-to-review"[\s\S]*?<p class="ka-kpi__value">1<\/p>\s*<p class="ka-kpi__context">Science, from Ana Lima<\/p>/', $html);
        $this->assertMatchesRegularExpression('/data-testid="kpi-parents-no-phone"[\s\S]*?<p class="ka-kpi__value">1<\/p>\s*<p class="ka-kpi__context">Ethan Walker&#039;s parent<\/p>/', $html);
        $this->assertStringContainsString("How are Primary Four A's English marks spread across grades?", $html);
        $this->assertSame(3, substr_count($html, 'data-testid="lowest-learner"'));
        $this->assertSame(3, substr_count($html, 'data-testid="attention-item"'));
    }

    public function test_the_subject_teacher_dashboard_shows_the_figures(): void
    {
        $html = $this->actingAs($this->subjectTeacher)->get('/teacher/dashboard')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/data-testid="kpi-sheets-to-submit"[\s\S]*?<p class="ka-kpi__value">1<\/p>\s*<p class="ka-kpi__context">Mathematics, Primary Four A<\/p>[\s\S]*?2 of 3 saved, 1 mark above 100/', $html);
        $this->assertMatchesRegularExpression('/data-testid="kpi-waiting"[\s\S]*?<p class="ka-kpi__context">Science, with Daniel Otieno<\/p>[\s\S]*?Since 1 December/', $html);
        $this->assertMatchesRegularExpression('/data-testid="kpi-approved"[\s\S]*?<p class="ka-kpi__value">0<\/p>\s*<p class="ka-kpi__context">of your 2 subjects, Mid Term<\/p>[\s\S]*?None yet/', $html);
        $this->assertStringContainsString('Fix Lucas Moreau&#039;s mark', $html);
        $this->assertStringContainsString('157 is above 100. Submit waits for it.', $html);
        $this->assertStringNotContainsString('data-testid="lowest-averages"', $html);
    }

    public function test_sheets_from_two_sittings_name_their_sitting_in_needs_attention(): void
    {
        // A second Mathematics sheet in the End of Term sitting, with saved marks: without the sitting
        // name the two "Submit Mathematics" rows read the same.
        $maths = $this->exams['Mathematics'];
        $endType = DB::table('exam_types')->insertGetId(['name' => 'End Of Term', 'code' => 'ET'.substr(uniqid(), -4), 'created_at' => now(), 'updated_at' => now()]);
        $this->exams['Mathematics End'] = Exam::withoutEvents(fn () => Exam::create([
            'school_id' => $this->school->id, 'standard_id' => $maths->standard_id, 'section_id' => $maths->section_id, 'subject_id' => $maths->subject_id,
            'teacher_id' => $this->subjectTeacher->id, 'exam_type_id' => $endType, 'academic_term_id' => $maths->academic_term_id, 'academic_year_id' => $maths->academic_year_id,
            'scheduled_at' => '2026-12-05 09:00:00',
        ]));
        [$maria, $lucas, $ethan] = $this->learners;
        $this->marks('Mathematics End', [$maria->id => 70, $lucas->id => 71, $ethan->id => 72]);

        $html = $this->actingAs($this->subjectTeacher)->get('/teacher/dashboard')->assertOk()->getContent();

        $this->assertStringContainsString('Fix Lucas Moreau&#039;s mark', $html);
        $this->assertStringContainsString('Open in Marks, Mathematics · Primary Four A · Mid Term', $html);
        $this->assertStringContainsString('Submit Mathematics, Primary Four A · End Of Term', $html);
        $this->assertStringContainsString('Open in Marks, Mathematics · Primary Four A · End Of Term', $html);
    }

    private function build(): void
    {
        $this->school = School::create(['name' => 'Teacher Figures School', 'slug' => 'tf-'.uniqid(), 'email' => uniqid().'@tf.test', 'phone' => '0770000003', 'status' => 1]);
        $this->classTeacher = $this->person(5, 'Daniel', 'Otieno');
        $this->subjectTeacher = $this->person(5, 'Ana', 'Lima');
        $year = AcademicYear::create(['school_id' => $this->school->id, 'name' => '2026', 'description' => 'y', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 1]);
        Cache::forget('academic_year_for_school_'.$this->school->id);
        $term = AcademicTerm::create(['school_id' => $this->school->id, 'academic_year_id' => $year->id, 'name' => 'Term 2', 'status' => 'current', 'starts_on' => '2026-05-01', 'ends_on' => '2026-12-20']);
        $standard = Standard::create(['school_id' => $this->school->id, 'name' => 'primary', 'order' => 1, 'status' => 1]);
        foreach ([[95, 100, 'D1', 1], [90, 94, 'D2', 2], [75, 89, 'C3', 3], [65, 74, 'C4', 4], [60, 64, 'C5', 5], [50, 59, 'C6', 6], [45, 49, 'P7', 7], [40, 44, 'P8', 8], [0, 39, 'F9', 9]] as [$min, $max, $grade, $points]) {
            SchoolGradingSystem::create(['school_id' => $this->school->id, 'standard_id' => $standard->id, 'grade' => $grade, 'points' => $points, 'min_score' => $min, 'max_score' => $max, 'remark' => '']);
        }
        $section = Section::create(['school_id' => $this->school->id, 'name' => 'Primary Four A', 'status' => 1]);
        $link = StandardLink::create(['school_id' => $this->school->id, 'academic_year_id' => $year->id, 'standard_id' => $standard->id, 'section_id' => $section->id, 'class_teacher_id' => $this->classTeacher->id, 'status' => 1]);
        $typeId = DB::table('exam_types')->insertGetId(['name' => 'Mid Term', 'code' => 'MT'.substr(uniqid(), -4), 'created_at' => now(), 'updated_at' => now()]);

        foreach (['Maria' => ['Lopez', '256700000101'], 'Lucas' => ['Moreau', '256700000102'], 'Ethan' => ['Walker', '']] as $first => [$last, $phone]) {
            $learner = $this->person(6, $first, $last);
            StudentAcademic::create(['school_id' => $this->school->id, 'academic_year_id' => $year->id, 'user_id' => $learner->id, 'standardLink_id' => $link->id]);
            $parent = $this->person(7, 'Parent', $last, $phone);
            StudentParentLink::create(['school_id' => $this->school->id, 'parent_id' => $parent->id, 'student_id' => $learner->id, 'status' => 1]);
            $this->learners[] = $learner;
        }

        foreach (['English' => $this->classTeacher, 'Social Studies' => $this->classTeacher, 'Science' => $this->subjectTeacher, 'Mathematics' => $this->subjectTeacher] as $name => $teacher) {
            $subject = Subject::create(['school_id' => $this->school->id, 'academic_year_id' => $year->id, 'standard_id' => $standard->id, 'section_id' => $section->id, 'name' => $name, 'type' => 'core', 'status' => 1]);
            $this->exams[$name] = Exam::withoutEvents(fn () => Exam::create([
                'school_id' => $this->school->id, 'standard_id' => $standard->id, 'section_id' => $section->id, 'subject_id' => $subject->id,
                'teacher_id' => $teacher->id, 'exam_type_id' => $typeId, 'academic_term_id' => $term->id, 'academic_year_id' => $year->id,
                'scheduled_at' => '2026-11-20 09:00:00',
            ]));
        }

        [$maria, $lucas, $ethan] = $this->learners;
        $this->marks('English', [$maria->id => 92, $lucas->id => 60, $ethan->id => '-']);
        $this->marks('Social Studies', [$maria->id => 80, $lucas->id => 50, $ethan->id => 40]);
        $this->marks('Science', [$maria->id => 70, $lucas->id => 70, $ethan->id => 70]);
        $this->marks('Mathematics', [$maria->id => 88, $lucas->id => 157, $ethan->id => 64]);
        $this->submit('English', 'approved', $this->classTeacher);
        $this->submit('Social Studies', 'approved', $this->classTeacher);
        $this->submit('Science', 'pending', $this->subjectTeacher);
    }

    private function person(int $group, string $first, string $last, ?string $phone = null): User
    {
        $user = User::factory()->create(['school_id' => $this->school->id, 'usergroup_id' => $group, 'status' => 'active', 'email_verified' => 1, 'mobile_no' => $phone]);
        Userprofile::create(['user_id' => $user->id, 'school_id' => $this->school->id, 'usergroup_id' => $group, 'firstname' => $first, 'lastname' => $last, 'status' => 'active']);

        return $user;
    }

    /** @param array<int, int|string> $values */
    private function marks(string $exam, array $values): void
    {
        $e = $this->exams[$exam];
        foreach ($values as $studentId => $value) {
            $absent = $value === '-';
            Marks::create([
                'student_id' => $studentId, 'exam_id' => $e->id, 'school_id' => $this->school->id, 'subject_id' => $e->subject_id,
                'teacher_id' => $e->teacher_id, 'section_id' => $e->section_id, 'marks' => $absent ? null : $value, 'grade' => '', 'absent' => $absent,
            ]);
        }
    }

    private function submit(string $exam, string $approval, User $teacher): void
    {
        $e = $this->exams[$exam];
        ExamMarksSubmission::create([
            'school_id' => $this->school->id, 'exam_id' => $e->id, 'class_id' => $e->section_id, 'subject_id' => $e->subject_id,
            'teacher_id' => $teacher->id, 'status' => $approval === 'approved' ? 'locked' : 'submitted', 'approval_status' => $approval,
            'submitted_at' => '2026-12-01 09:00:00', 'approved_at' => $approval === 'approved' ? '2026-12-02 09:00:00' : null,
        ]);
    }
}
