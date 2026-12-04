<?php

namespace Tests\Feature\Marks;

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
use App\Models\Subject;
use App\Models\User;
use App\Models\Userprofile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The class teacher's review of a submitted subject (Ledger handoff, section 5): read-only marks with
 * grades, Approve, and Send back with a required note.
 */
class MarkReviewTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $classTeacher;

    private User $subjectTeacher;

    private Exam $exam;

    private Exam $secondSubject;

    private User $nia;

    private User $owen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(VerifyCsrfToken::class);
        $this->withoutMiddleware(MustBeTeacher::class);

        DB::table('usergroups')->upsert([
            ['id' => 5, 'name' => 'teacher', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 6, 'name' => 'student', 'created_at' => now(), 'updated_at' => now()],
        ], 'id');

        $this->school = $this->school('Northwind Review');
        $this->classTeacher = User::factory()->create(['usergroup_id' => 5, 'school_id' => $this->school->id, 'name' => 'Class Teacher']);
        $this->subjectTeacher = User::factory()->create(['usergroup_id' => 5, 'school_id' => $this->school->id, 'name' => 'Sam Okello']);

        $year = AcademicYear::create(['school_id' => $this->school->id, 'name' => '2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 1]);
        $term = AcademicTerm::create(['school_id' => $this->school->id, 'academic_year_id' => $year->id, 'name' => 'Term 1', 'status' => 'current', 'starts_on' => '2026-01-01', 'ends_on' => '2026-04-30']);
        $standard = Standard::create(['school_id' => $this->school->id, 'name' => 'Lower', 'order' => 1, 'status' => 1]);
        $section = Section::create(['school_id' => $this->school->id, 'name' => 'P.4', 'status' => 1]);
        $link = StandardLink::create([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'standard_id' => $standard->id,
            'section_id' => $section->id, 'class_teacher_id' => $this->classTeacher->id, 'stream' => 'A', 'status' => 1,
        ]);
        $this->nia = $this->learner($link, $year, 'Nia', 'Cole', 'KLS0091111');
        $this->owen = $this->learner($link, $year, 'Owen', 'Blake', 'KLS0091112');

        SchoolGradingSystem::create(['school_id' => $this->school->id, 'standard_id' => $standard->id, 'grade' => 'D1', 'points' => 1, 'min_score' => 80, 'max_score' => 100, 'remark' => 'Excellent']);
        SchoolGradingSystem::create(['school_id' => $this->school->id, 'standard_id' => $standard->id, 'grade' => 'C3', 'points' => 3, 'min_score' => 0, 'max_score' => 79, 'remark' => 'Fair']);

        $type = ExamType::create(['name' => 'Mid Term', 'code' => 'MID', 'contributes_to_report_total' => 1]);
        $science = Subject::create(['school_id' => $this->school->id, 'standard_id' => $standard->id, 'section_id' => $section->id, 'academic_year_id' => $year->id, 'name' => 'Science', 'type' => 'core', 'status' => 1]);
        $english = Subject::create(['school_id' => $this->school->id, 'standard_id' => $standard->id, 'section_id' => $section->id, 'academic_year_id' => $year->id, 'name' => 'English', 'type' => 'core', 'status' => 1]);
        $exam = fn (Subject $subject) => Exam::create([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'academic_term_id' => $term->id,
            'standard_id' => $standard->id, 'section_id' => $section->id, 'subject_id' => $subject->id,
            'teacher_id' => $this->subjectTeacher->id, 'exam_type_id' => $type->id, 'status' => 'undone',
        ]);
        $this->exam = $exam($science);
        $this->secondSubject = $exam($english);

        foreach ([[$this->nia, 84], [$this->owen, 61]] as [$learner, $mark]) {
            Marks::create([
                'school_id' => $this->school->id, 'exam_id' => $this->exam->id, 'subject_id' => $science->id,
                'section_id' => $section->id, 'student_id' => $learner->id, 'teacher_id' => $this->subjectTeacher->id, 'marks' => $mark, 'grade' => '',
            ]);
        }
        $this->submitted($this->exam);
    }

    public function test_the_review_shows_the_saved_marks_read_only_with_grades_and_who_submitted(): void
    {
        $page = $this->actingAs($this->classTeacher)->get(route('teacher.marks.approvals.show', $this->exam))->assertOk();

        $page->assertSee('Waiting for you')
            ->assertSee('2 saved · Total 145 · Average 73 across 2')
            ->assertSee('submitted by Sam Okello on', false)
            ->assertSee('Check the marks, then approve them or send them back with a note.')
            ->assertSee('Note for Sam Okello')
            ->assertSee('Send back to Sam Okello');
        $html = $page->getContent();
        $this->assertStringContainsString('data-testid="review-grade-'.$this->nia->id.'">D1<', $html);
        $this->assertStringContainsString('data-testid="review-grade-'.$this->owen->id.'">C3<', $html);
        $this->assertStringNotContainsString('data-mark-field', $html, 'Marks are read-only on the review.');
        // Send back to … starts disabled: the note is required.
        $this->assertMatchesRegularExpression('/data-testid="send-back-submit"[^>]*disabled/s', $html);
    }

    public function test_approving_changes_no_figure_and_shows_the_approved_state(): void
    {
        $before = Marks::where('exam_id', $this->exam->id)->orderBy('student_id')->pluck('marks')->all();

        $this->actingAs($this->classTeacher)
            ->from(route('teacher.marks.approvals.show', $this->exam))
            ->post(route('teacher.marks.approvals.approve', $this->exam), ['class_id' => $this->exam->section_id, 'subject_id' => $this->exam->subject_id])
            ->assertRedirect(route('teacher.marks.approvals.show', $this->exam));

        $this->assertSame($before, Marks::where('exam_id', $this->exam->id)->orderBy('student_id')->pluck('marks')->all());
        $this->assertTrue(ExamMarksSubmission::where('exam_id', $this->exam->id)->first()->isApproved());

        $this->actingAs($this->classTeacher)->get(route('teacher.marks.approvals.show', $this->exam))
            ->assertOk()
            ->assertSee('2 saved · Total 145 · Average 73 across 2')
            ->assertSee('Science approved on', false)
            ->assertSee('Sam Okello has been told. 1 of 2 subjects is approved.')
            ->assertSee('Nothing to do now. Release the report cards when both subjects are approved.')
            ->assertSee('Go to report cards')
            ->assertDontSee('Send back to Sam Okello');
    }

    public function test_the_approved_counts_use_the_right_plural(): void
    {
        $this->assertSame('1 of 4 subjects is approved.', \App\Services\Marks\MarkReviewSheet::approvedCount(1, 4));
        $this->assertSame('2 of 4 subjects are approved.', \App\Services\Marks\MarkReviewSheet::approvedCount(2, 4));
        $this->assertSame('0 of 4 subjects are approved.', \App\Services\Marks\MarkReviewSheet::approvedCount(0, 4));
        $this->assertSame('1 of 1 subject is approved.', \App\Services\Marks\MarkReviewSheet::approvedCount(1, 1));
        $this->assertSame('Nothing to do now. Release the report cards when the subject is approved.', \App\Services\Marks\MarkReviewSheet::approvedFooter(1));
        $this->assertSame('Nothing to do now. Release the report cards when both subjects are approved.', \App\Services\Marks\MarkReviewSheet::approvedFooter(2));
        $this->assertSame('Nothing to do now. Release the report cards when all four subjects are approved.', \App\Services\Marks\MarkReviewSheet::approvedFooter(4));

        // Both subjects approved: the banner says "are".
        ExamMarksSubmission::where('exam_id', $this->exam->id)->update(['approval_status' => 'approved', 'status' => 'approved', 'approved_at' => now()]);
        $this->submitted($this->secondSubject)->update(['approval_status' => 'approved', 'status' => 'approved', 'approved_at' => now()]);
        $this->actingAs($this->classTeacher)->get(route('teacher.marks.approvals.show', $this->exam))
            ->assertOk()
            ->assertSee('2 of 2 subjects are approved.');
    }

    public function test_send_back_needs_a_note_of_ten_characters_and_returns_to_the_list(): void
    {
        $this->actingAs($this->classTeacher)
            ->from(route('teacher.marks.approvals.show', $this->exam))
            ->post(route('teacher.marks.approvals.reject', $this->exam), ['class_id' => $this->exam->section_id, 'subject_id' => $this->exam->subject_id, 'return_reason' => 'Too short'])
            ->assertRedirect(route('teacher.marks.approvals.show', $this->exam))
            ->assertSessionHasErrors('return_reason');
        $this->assertTrue(ExamMarksSubmission::where('exam_id', $this->exam->id)->first()->isApprovable());

        $this->actingAs($this->classTeacher)
            ->from(route('teacher.marks.approvals.show', $this->exam))
            ->post(route('teacher.marks.approvals.reject', $this->exam), ['class_id' => $this->exam->section_id, 'subject_id' => $this->exam->subject_id, 'return_reason' => 'Rows 1 and 2 look like English marks.'])
            ->assertRedirect(route('teacher.marks.approvals'));

        $row = ExamMarksSubmission::where('exam_id', $this->exam->id)->first();
        $this->assertTrue($row->isReturned());
        $this->assertSame('Rows 1 and 2 look like English marks.', $row->rejection_reason);
        $this->assertSame([84.0, 61.0], Marks::where('exam_id', $this->exam->id)->orderBy('student_id')->pluck('marks')->map(fn ($m) => (float) $m)->all());

        // The subject teacher sees the note on the marks sheet.
        $this->actingAs($this->subjectTeacher)->get(route('teacher.exam.marks.enter', $this->exam))
            ->assertOk()
            ->assertSee('Rows 1 and 2 look like English marks.');
    }

    public function test_the_list_links_each_waiting_subject_to_its_review(): void
    {
        $this->actingAs($this->classTeacher)->get(route('teacher.marks.approvals'))
            ->assertOk()
            ->assertSee('1 subject is waiting for your review')
            ->assertSee(route('teacher.marks.approvals.show', $this->exam), false)
            ->assertDontSee('return_reason', false);
    }

    public function test_only_the_class_teacher_reviews_and_another_school_gets_a_404(): void
    {
        $this->actingAs($this->subjectTeacher)->get(route('teacher.marks.approvals.show', $this->exam))->assertForbidden();

        $other = $this->school('Elsewhere');
        $stranger = User::factory()->create(['usergroup_id' => 5, 'school_id' => $other->id, 'name' => 'Stranger']);
        $this->actingAs($stranger)->get(route('teacher.marks.approvals.show', $this->exam))->assertNotFound();
    }

    private function submitted(Exam $exam): ExamMarksSubmission
    {
        return ExamMarksSubmission::create([
            'school_id' => $exam->school_id, 'exam_id' => $exam->id, 'class_id' => $exam->section_id,
            'subject_id' => $exam->subject_id, 'teacher_id' => $exam->teacher_id,
            'status' => 'submitted', 'approval_status' => 'pending', 'submitted_at' => now(),
        ]);
    }

    private function school(string $name): School
    {
        return School::create([
            'name' => $name.' '.uniqid(), 'slug' => 'school-'.uniqid(), 'email' => uniqid().'@review.test',
            'phone' => '555'.random_int(1000000, 9999999), 'status' => 1,
        ]);
    }

    private function learner(StandardLink $link, AcademicYear $year, string $first, string $last, string $kls): User
    {
        $student = User::factory()->create([
            'usergroup_id' => 6, 'school_id' => $this->school->id, 'name' => $first.' '.$last,
            'status' => 'active', 'registration_number' => $kls,
        ]);
        Userprofile::create(['user_id' => $student->id, 'school_id' => $this->school->id, 'usergroup_id' => 6, 'firstname' => $first, 'lastname' => $last, 'status' => 'active']);
        StudentAcademic::create(['school_id' => $this->school->id, 'academic_year_id' => $year->id, 'user_id' => $student->id, 'standardLink_id' => $link->id]);

        return $student;
    }
}
