<?php

namespace Tests\Feature\Marks;

use App\Http\Middleware\MustBePrivilege;
use App\Http\Middleware\MustBeTeacher;
use App\Http\Middleware\VerifyCsrfToken;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Academics\Exam;
use App\Models\Academics\ExamMarksSubmission;
use App\Models\Academics\ExamType;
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
use App\Models\WhatsAppUser;
use App\Services\Marks\ExamMarkWriter;
use App\Services\Marks\MarksSubmissionService;
use App\Services\Results\ResultCell;
use App\Services\Results\ResultsQuery;
use App\Services\Results\ResultsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MarksFollowUpTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private AcademicYear $year;

    private AcademicTerm $term;

    private Section $section;

    private Standard $standard;

    private Subject $subject;

    private Exam $exam;

    private User $teacher;

    private User $admin;

    private User $amina;

    private User $brian;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(VerifyCsrfToken::class);
        $this->withoutMiddleware(MustBePrivilege::class);
        $this->withoutMiddleware(MustBeTeacher::class);

        DB::table('usergroups')->insert([
            ['id' => 3, 'name' => 'schooladmin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 5, 'name' => 'teacher', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 6, 'name' => 'student', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 7, 'name' => 'parent', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->school = School::create([
            'name' => 'Follow Up School', 'slug' => 'follow-up-'.uniqid(), 'email' => uniqid().'@t.ug',
            'phone' => '0700000099', 'status' => 1,
        ]);
        $this->year = AcademicYear::create([
            'school_id' => $this->school->id, 'name' => '2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 1,
        ]);
        $this->term = AcademicTerm::create([
            'school_id' => $this->school->id, 'academic_year_id' => $this->year->id,
            'name' => 'Term 1', 'status' => 'current', 'starts_on' => '2026-01-01', 'ends_on' => '2026-04-30',
        ]);
        $this->standard = Standard::create(['school_id' => $this->school->id, 'name' => 'primary', 'order' => 1, 'status' => 1]);
        $this->section = Section::create(['school_id' => $this->school->id, 'name' => 'Primary Five', 'status' => 1]);
        $link = StandardLink::create([
            'school_id' => $this->school->id, 'academic_year_id' => $this->year->id,
            'standard_id' => $this->standard->id, 'section_id' => $this->section->id, 'status' => 1,
        ]);
        $this->subject = Subject::create([
            'school_id' => $this->school->id, 'academic_year_id' => $this->year->id,
            'standard_id' => $this->standard->id, 'section_id' => $this->section->id,
            'name' => 'Mathematics', 'code' => 'MAT', 'type' => 'core', 'status' => 1,
        ]);
        $type = ExamType::create(['name' => 'End of Term', 'code' => 'EOT', 'contributes_to_report_total' => true]);
        $this->teacher = $this->person(5, 'Maths Teacher');
        $this->admin = $this->person(3, 'School Admin');
        $this->amina = $this->person(6, 'Amina Follow', 'Amina', 'Follow');
        $this->brian = $this->person(6, 'Brian Follow', 'Brian', 'Follow');
        foreach ([$this->amina, $this->brian] as $student) {
            StudentAcademic::create([
                'school_id' => $this->school->id, 'academic_year_id' => $this->year->id,
                'user_id' => $student->id, 'standardLink_id' => $link->id,
            ]);
        }
        $this->exam = Exam::create([
            'school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'academic_term_id' => $this->term->id,
            'standard_id' => $this->standard->id, 'section_id' => $this->section->id, 'subject_id' => $this->subject->id,
            'teacher_id' => $this->teacher->id, 'exam_type_id' => $type->id, 'status' => 'undone',
        ]);
    }

    public function test_ab_is_entered_and_left_out_of_the_total(): void
    {
        $writer = app(ExamMarkWriter::class);
        SchoolGradingSystem::create([
            'school_id' => $this->school->id, 'standard_id' => $this->standard->id,
            'grade' => 'A', 'points' => 1, 'min_score' => 0, 'max_score' => 100, 'remark' => 'Good',
        ]);
        $writer->save($this->teacher, $this->exam, $this->amina->id, 80);
        $writer->save($this->teacher, $this->exam, $this->brian->id, 'AB');

        $absent = Marks::query()->where('student_id', $this->brian->id)->first();
        $this->assertTrue($absent->isAbsent());
        $this->assertNull($absent->marks);
        $this->assertSame('AB', $absent->grade);

        $sheet = app(ResultsService::class)->sheet(new ResultsQuery(
            schoolId: (int) $this->school->id,
            sectionId: (int) $this->section->id,
            academicTermId: (int) $this->term->id,
            examTypeId: (int) $this->exam->exam_type_id,
        ));
        $rows = collect($sheet->students)->keyBy(fn ($student) => $student->studentId);
        $this->assertEquals(80.0, $rows[$this->amina->id]->total);
        $this->assertEquals(80.0, $rows[$this->amina->id]->average);
        $this->assertSame('1', $rows[$this->amina->id]->division);
        $this->assertSame(1, $rows[$this->amina->id]->classPosition);
        $this->assertSame(2, $rows[$this->amina->id]->classOutOf);
        $this->assertEquals(0.0, $rows[$this->brian->id]->total);
        $this->assertEquals(0.0, $rows[$this->brian->id]->average);
        $this->assertSame('1', $rows[$this->brian->id]->division);
        $this->assertSame(1, $rows[$this->brian->id]->classPosition);
        $this->assertSame(2, $rows[$this->brian->id]->classOutOf);
        $this->assertSame(ResultCell::ABSENT, $rows[$this->brian->id]->cell((int) $this->subject->id)->status);
        $summary = collect($sheet->summary->subjects)->firstWhere('subjectId', (int) $this->subject->id);
        $this->assertEquals(80.0, $summary['average']);
        $this->assertSame(1, $summary['markedCount']);

        $html = $this->actingAs($this->teacher)
            ->get(route('teacher.exam.marks.enter', $this->exam))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('value="–"', $html, 'an absent row shows as no mark on the sheet');
        $this->assertStringContainsString('Saved · no mark', $html);
        $this->assertStringNotContainsString('value="AB"', $html);
        $this->assertStringContainsString('value="80"', $html);

        app(MarksSubmissionService::class)->submit($this->exam, $this->teacher);
        $this->assertSame('submitted', ExamMarksSubmission::query()->where('exam_id', $this->exam->id)->value('status'));
    }

    public function test_typing_abs_stores_the_absence_and_the_screen_shows_abs(): void
    {
        app(ExamMarkWriter::class)->save($this->teacher, $this->exam, $this->brian->id, 'abs');

        $absent = Marks::query()->where('student_id', $this->brian->id)->first();
        $this->assertTrue($absent->isAbsent());
        $this->assertNull($absent->marks);
        $this->assertSame('AB', $absent->grade);

        $sheet = $this->actingAs($this->admin)->get(route('admin.marks.filter', [
            'class' => $this->section->id,
            'term' => $this->term->id,
            'examType' => $this->exam->exam_type_id,
        ]))->assertOk()->getContent();
        $this->assertStringContainsString('data-testid="marks-cell-dash">—</span>', $sheet);
        $this->assertStringNotContainsString('data-testid="marks-cell-absent">ABS<', $sheet);
        $this->assertStringNotContainsString('data-testid="marks-cell-absent">AB<', $sheet);

        $release = $this->actingAs($this->admin)
            ->get(route('admin.marks.releases.create', ['exam_id' => $this->exam->id]))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('>ABS<', $release);
        $this->assertStringNotContainsString('>AB<', $release);

        $parent = view('parent.partials.grades-panel', [
            'grades' => [
                'exam_groups' => [[
                    'exam_type' => 'Opening paper',
                    'subjects' => [[
                        'name' => 'Science',
                        'score' => 0,
                        'total' => 100,
                        'grade' => '—',
                        'shown' => 'ABS',
                    ]],
                ]],
            ],
        ])->render();
        $this->assertStringContainsString('>ABS<', $parent);
        $this->assertStringNotContainsString('>AB<', $parent);
    }

    public function test_the_report_card_prints_ab_and_does_not_add_it(): void
    {
        app(ExamMarkWriter::class)->save($this->teacher, $this->exam, $this->brian->id, 'AB');
        $mark = Marks::query()->with('exam.academicTerm.academicYear')->where('student_id', $this->brian->id)->first();
        $learner = User::with('school')->find($this->brian->id);
        $learner->setRelation('marks', collect([$mark]));
        $stdLink = StandardLink::query()->where('section_id', $this->section->id)->first();

        $html = view('admin.marks.student-report', [
            'learner' => $learner,
            'class_name' => 'Primary Five',
            'grade' => ['agg' => null],
            'isNursery' => false,
            'midExams' => collect(),
            'eotExams' => collect([$this->exam->load('examType')]),
            'subjects' => collect([$this->subject]),
            'grading_system' => collect(),
            'stdLink' => $stdLink,
            'examinedSubjectCount' => 1,
            'total' => null,
            'myPos' => 0,
            'totalLearners' => 1,
            'nextTerm' => null,
        ])->render();

        $this->assertMatchesRegularExpression('/Mark Gained[\s\S]*\bABS\b/', $html);
        $this->assertDoesNotMatchRegularExpression('/Mark Gained[\s\S]*\bAB\b/', $html);
        $this->assertMatchesRegularExpression('/TOTAL<\/strong><\/td>\s*<td>[^<]*<\/td>\s*<td><strong>\s*<\/strong>/', $html);
        $this->assertStringNotContainsString('>0<', $html);
    }

    public function test_a_null_mark_does_not_break_the_sheet_or_the_release_page(): void
    {
        Marks::create([
            'student_id' => $this->amina->id,
            'subject_id' => $this->subject->id,
            'section_id' => $this->section->id,
            'exam_id' => $this->exam->id,
            'teacher_id' => $this->teacher->id,
            'school_id' => $this->school->id,
            'marks' => null,
            'grade' => '',
            'absent' => false,
        ]);

        $sheet = $this->actingAs($this->admin)->get(route('admin.marks.filter', [
            'class' => $this->section->id,
            'term' => $this->term->id,
            'examType' => $this->exam->exam_type_id,
        ]))->assertOk()->getContent();
        $this->assertStringContainsString('data-testid="marks-phone-card"', $sheet);
        $this->assertStringContainsString('Amina Follow', $sheet);
        $this->assertMatchesRegularExpression('/data-testid="marks-phone-total">\s*—\s*</', $sheet);

        $release = $this->actingAs($this->admin)
            ->get(route('admin.marks.releases.create', ['exam_id' => $this->exam->id]))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('data-testid="release-steps"', $release);
        $this->assertStringContainsString('data-testid="release-audience"', $release);
        $this->assertStringContainsString('Who will be told', $release);
        $this->assertStringContainsString('No marks yet for this exam in the chosen class.', $release);
    }

    public function test_rolling_back_absent_marks_refuses_while_an_absence_exists(): void
    {
        app(ExamMarkWriter::class)->save($this->teacher, $this->exam, $this->brian->id, 'AB');
        $migration = require database_path('migrations/2026_11_04_210000_add_absent_to_marks_table.php');

        try {
            $migration->down();
            $this->fail('Rolling back must refuse while an absence is stored.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('marks.absent = true', $e->getMessage());
            $this->assertStringContainsString('must not turn AB into 0', $e->getMessage());
        }

        $row = Marks::query()->where('student_id', $this->brian->id)->first();
        $this->assertTrue($row->isAbsent());
        $this->assertNull($row->marks);
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumn('marks', 'absent'));

        Marks::query()->where('absent', true)->delete();
        $migration->down();
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('marks', 'absent'));

        $migration->up();
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumn('marks', 'absent'));
    }

    public function test_a_mark_above_the_maximum_blocks_submit(): void
    {
        app(ExamMarkWriter::class)->save($this->teacher, $this->exam, $this->amina->id, 105);
        app(ExamMarkWriter::class)->save($this->teacher, $this->exam, $this->brian->id, 'AB');

        $html = $this->actingAs($this->teacher)->get(route('teacher.exam.marks.enter', $this->exam))->assertOk()->getContent();
        $this->assertStringContainsString('data-state="above_100" data-testid="mark-row-'.$this->amina->id.'"', $html);
        $this->assertStringContainsString('Above 100', $html);

        try {
            app(MarksSubmissionService::class)->submit($this->exam, $this->teacher);
            $this->fail('A mark above 100 must not be submitted.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('above 100', $e->getMessage());
        }
        $this->assertDatabaseMissing('exam_marks_submissions', ['exam_id' => $this->exam->id]);
    }

    public function test_release_page_shows_the_three_steps_and_the_audience(): void
    {
        app(ExamMarkWriter::class)->save($this->teacher, $this->exam, $this->amina->id, 70);
        $parent = $this->person(7, 'Parent Follow');
        StudentParentLink::create([
            'school_id' => $this->school->id, 'student_id' => $this->amina->id, 'parent_id' => $parent->id, 'status' => 1,
        ]);
        WhatsAppUser::create([
            'school_id' => $this->school->id, 'user_id' => $parent->id, 'phone' => '256700000111', 'opted_in' => true,
        ]);

        $html = $this->actingAs($this->admin)
            ->get(route('admin.marks.releases.create', ['exam_id' => $this->exam->id]))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-testid="release-steps"', $html);
        $this->assertStringContainsString('All subjects approved', $html);
        // The Preview step shows only for a pilot to chosen people; a whole-class release has two steps.
        $this->assertMatchesRegularExpression('/data-testid="release-step-preview"\s+hidden\s*>/', $html);
        $this->assertMatchesRegularExpression('/data-testid="release-step-release-number">2</', $html);
        $this->assertStringContainsString('>Release<', $html);
        $this->assertStringContainsString('data-testid="release-audience"', $html);
        $this->assertStringContainsString('Who will be told', $html);
        $this->assertStringContainsString('on WhatsApp', $html);
        $this->assertStringContainsString('Marks Release', $html);
    }

    public function test_the_mark_sheet_includes_a_phone_card_per_student(): void
    {
        app(ExamMarkWriter::class)->save($this->teacher, $this->exam, $this->amina->id, 70);

        $html = $this->actingAs($this->admin)->get(route('admin.marks.filter', [
            'class' => $this->section->id,
            'term' => $this->term->id,
            'examType' => $this->exam->exam_type_id,
        ]))->assertOk()->getContent();

        $this->assertStringContainsString('data-testid="marks-phone-card"', $html);
        $this->assertStringContainsString('data-testid="marks-phone-position"', $html);
        $this->assertStringContainsString('of ', $html);
    }

    public function test_release_stays_disabled_with_its_reason_until_every_subject_is_approved(): void
    {
        app(ExamMarkWriter::class)->save($this->teacher, $this->exam, $this->amina->id, 70);
        $page = fn () => $this->actingAs($this->admin)
            ->get(route('admin.marks.releases.create', ['exam_id' => $this->exam->id]))
            ->assertOk()
            ->getContent();

        $html = $page();
        $this->assertMatchesRegularExpression('/<button type="submit"[^>]*\sdisabled aria-describedby="release-blocked-reason"[^>]*data-testid="release-marks-confirm"/', $html);
        $this->assertMatchesRegularExpression('/id="release-blocked-reason" data-testid="release-blocked-reason">\s*(Nothing to release yet|1 subject is not approved yet)/', $html);

        $submission = $this->submission($this->exam);
        $this->actingAs($this->admin)
            ->post(route('admin.marks.submissions.approve-selected'), ['submission_ids' => [$submission->id]])
            ->assertRedirect();

        $html = $page();
        $this->assertStringNotContainsString('data-testid="release-blocked-reason"', $html);
        $this->assertDoesNotMatchRegularExpression('/<button type="submit"[^>]*\sdisabled[^>]*data-testid="release-marks-confirm"/', $html);
    }

    public function test_selected_submissions_are_approved_one_by_one(): void
    {
        $first = $this->submission($this->exam);
        $otherSubject = Subject::create([
            'school_id' => $this->school->id, 'academic_year_id' => $this->year->id,
            'standard_id' => $this->standard->id, 'section_id' => $this->section->id,
            'name' => 'English', 'code' => 'ENG', 'type' => 'core', 'status' => 1,
        ]);
        $secondExam = Exam::create([
            'school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'academic_term_id' => $this->term->id,
            'standard_id' => $this->standard->id, 'section_id' => $this->section->id, 'subject_id' => $otherSubject->id,
            'teacher_id' => $this->teacher->id, 'exam_type_id' => $this->exam->exam_type_id, 'status' => 'undone',
        ]);
        $second = $this->submission($secondExam);
        $otherSchool = School::create([
            'name' => 'Other Follow', 'slug' => 'other-follow-'.uniqid(), 'email' => uniqid().'@t.ug', 'phone' => '0700000088', 'status' => 1,
        ]);
        $otherSection = Section::create(['school_id' => $otherSchool->id, 'name' => 'Other Class', 'status' => 1]);
        $foreign = ExamMarksSubmission::query()->create([
            'school_id' => $otherSchool->id, 'exam_id' => $this->exam->id, 'class_id' => $otherSection->id,
            'subject_id' => $this->subject->id, 'teacher_id' => $this->teacher->id, 'status' => 'submitted', 'approval_status' => 'pending',
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.marks.submissions.approve-selected'), [
                'submission_ids' => [$first->id, $second->id, $foreign->id, 999999],
            ])
            ->assertRedirect()
            ->assertSessionHas('successmessage');

        $first->refresh();
        $second->refresh();
        $foreign->refresh();
        $this->assertSame('approved', $first->status);
        $this->assertSame('approved', $first->approval_status);
        $this->assertSame((int) $this->admin->id, (int) $first->approved_by);
        $this->assertNotNull($first->approved_at);
        $this->assertSame('approved', $second->status);
        $this->assertSame('approved', $second->approval_status);
        $this->assertSame((int) $this->admin->id, (int) $second->approved_by);
        $this->assertSame('submitted', $foreign->status);
        $this->assertSame('pending', $foreign->approval_status);

        try {
            app(MarksSubmissionService::class)->approveSelected($this->teacher, [$first->id]);
            $this->fail('A teacher cannot approve submissions.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }

    private function submission(Exam $exam): ExamMarksSubmission
    {
        return ExamMarksSubmission::query()->create([
            'school_id' => $this->school->id,
            'exam_id' => $exam->id,
            'class_id' => $exam->section_id,
            'subject_id' => $exam->subject_id,
            'teacher_id' => $this->teacher->id,
            'status' => 'submitted',
            'approval_status' => 'pending',
            'submitted_at' => now(),
        ]);
    }

    private function person(int $group, string $name, ?string $first = null, ?string $last = null): User
    {
        $user = User::create([
            'school_id' => $this->school->id, 'usergroup_id' => $group, 'name' => $name,
            'email' => strtolower(str_replace(' ', '.', $name)).'-'.uniqid().'@t.ug',
            'password' => bcrypt('secret'),
        ]);
        Userprofile::create([
            'school_id' => $this->school->id, 'user_id' => $user->id, 'usergroup_id' => $group,
            'firstname' => $first ?? $name, 'lastname' => $last ?? 'User',
        ]);

        return $user;
    }
}
