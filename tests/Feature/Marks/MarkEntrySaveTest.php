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
use App\Events\MarksUpdated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The per-mark save behind the marks entry sheet (MarkEntryController): each mark saves by itself, a
 * change made meanwhile on another device comes back as a conflict with both marks (decision D14), and
 * routine entry does not send admins a WhatsApp per mark.
 */
class MarkEntrySaveTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $subjectTeacher;

    private User $peerTeacher;

    private User $student;

    private User $secondStudent;

    private Exam $exam;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(VerifyCsrfToken::class);
        $this->withoutMiddleware(MustBeTeacher::class);

        DB::table('usergroups')->upsert([
            ['id' => 5, 'name' => 'teacher', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 6, 'name' => 'student', 'created_at' => now(), 'updated_at' => now()],
        ], 'id');

        $this->school = School::create([
            'name' => 'Northwind Phone '.uniqid(),
            'slug' => 'northwind-phone-'.uniqid(),
            'email' => uniqid().'@northwind-phone.test',
            'phone' => '555'.random_int(1000000, 9999999),
            'status' => 1,
        ]);

        $this->subjectTeacher = User::factory()->create([
            'usergroup_id' => 5, 'school_id' => $this->school->id, 'name' => 'Subject Teacher',
        ]);
        $classTeacher = User::factory()->create([
            'usergroup_id' => 5, 'school_id' => $this->school->id, 'name' => 'Class Teacher',
        ]);
        $this->peerTeacher = User::factory()->create([
            'usergroup_id' => 5, 'school_id' => $this->school->id, 'name' => 'Peer Teacher',
        ]);

        $year = AcademicYear::create([
            'school_id' => $this->school->id, 'name' => '2026',
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 1,
        ]);
        $term = AcademicTerm::create([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id,
            'name' => 'Term 1', 'status' => 'current',
            'starts_on' => '2026-01-01', 'ends_on' => '2026-04-30',
        ]);
        $standard = Standard::create([
            'school_id' => $this->school->id, 'name' => 'Lower', 'order' => 1, 'status' => 1,
        ]);
        $section = Section::create([
            'school_id' => $this->school->id, 'name' => 'Blue', 'status' => 1,
        ]);
        $link = StandardLink::create([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id,
            'standard_id' => $standard->id, 'section_id' => $section->id,
            'class_teacher_id' => $classTeacher->id, 'stream' => 'A', 'status' => 1,
        ]);
        $this->student = $this->learner($link, $year, 'Nia Cole', 'Nia', 'Cole', 'KLS0091111');
        $this->secondStudent = $this->learner($link, $year, 'Owen Blake', 'Owen', 'Blake', 'KLS0091112');

        $subject = Subject::create([
            'school_id' => $this->school->id, 'standard_id' => $standard->id, 'section_id' => $section->id,
            'academic_year_id' => $year->id, 'name' => 'Mathematics', 'type' => 'core', 'status' => 1,
        ]);
        $type = ExamType::create(['name' => 'Mid Term', 'code' => 'MID', 'contributes_to_report_total' => 1]);
        SchoolGradingSystem::create([
            'school_id' => $this->school->id, 'standard_id' => $standard->id,
            'grade' => 'A', 'points' => 1, 'min_score' => 80, 'max_score' => 100, 'remark' => 'Excellent',
        ]);
        SchoolGradingSystem::create([
            'school_id' => $this->school->id, 'standard_id' => $standard->id,
            'grade' => 'C', 'points' => 3, 'min_score' => 0, 'max_score' => 79, 'remark' => 'Fair',
        ]);

        $this->exam = Exam::create([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'academic_term_id' => $term->id,
            'standard_id' => $standard->id, 'section_id' => $section->id, 'subject_id' => $subject->id,
            'teacher_id' => $this->subjectTeacher->id, 'exam_type_id' => $type->id, 'status' => 'undone',
        ]);
    }

    private function saveUrl(User $student, ?Exam $exam = null): string
    {
        return route('teacher.exam.marks.learner.save', [$exam ?? $this->exam, $student->id]);
    }

    private function stored(User $student): ?Marks
    {
        return Marks::query()->where('exam_id', $this->exam->id)->where('student_id', $student->id)->first();
    }

    public function test_a_mark_saves_by_itself_and_is_logged(): void
    {
        $this->actingAs($this->subjectTeacher)
            ->postJson($this->saveUrl($this->student), ['mark' => '72.50', 'base' => ''])
            ->assertOk()
            ->assertExactJson(['value' => '72.5', 'state' => 'saved']);

        $this->assertEquals(72.5, (float) $this->stored($this->student)->marks);
        $this->assertDatabaseHas('activity_log', ['log_name' => 'marks', 'description' => 'mark.saved']);

        $history = $this->actingAs($this->subjectTeacher)
            ->getJson(route('teacher.exam.marks.learner.history', [$this->exam, $this->student->id]))
            ->assertOk()
            ->json('entries');
        $this->assertCount(1, $history);
        $this->assertSame('Not entered', $history[0]['from']);
        $this->assertSame('72.5', $history[0]['to']);
        $this->assertSame('Subject Teacher', $history[0]['who']);
    }

    public function test_a_dash_saves_no_mark_and_an_empty_field_clears_the_mark(): void
    {
        $this->actingAs($this->subjectTeacher)
            ->postJson($this->saveUrl($this->student), ['mark' => '–', 'base' => ''])
            ->assertOk()
            ->assertExactJson(['value' => '-', 'state' => 'no_mark']);
        $row = $this->stored($this->student);
        $this->assertTrue($row->isAbsent());
        $this->assertNull($row->marks);

        $this->actingAs($this->subjectTeacher)
            ->postJson($this->saveUrl($this->student), ['mark' => '', 'base' => '-'])
            ->assertOk()
            ->assertExactJson(['value' => '', 'state' => 'not_entered']);
        $row = $this->stored($this->student)->fresh();
        $this->assertFalse((bool) $row->absent);
        $this->assertNull($row->marks);
    }

    public function test_157_is_refused_and_nothing_is_written(): void
    {
        $this->actingAs($this->subjectTeacher)
            ->postJson($this->saveUrl($this->student), ['mark' => '157', 'base' => ''])
            ->assertStatus(422)
            ->assertJson(['error' => 'above_100', 'message' => 'Marks are out of 100.']);

        $this->actingAs($this->subjectTeacher)
            ->postJson($this->saveUrl($this->student), ['mark' => 'seventy', 'base' => ''])
            ->assertStatus(422)
            ->assertJson(['error' => 'not_a_mark']);

        $this->assertNull($this->stored($this->student));
    }

    public function test_D14_a_mark_changed_on_another_device_comes_back_as_a_conflict_with_both_marks(): void
    {
        // Device one saved 60; device two (which last saw an empty field) now sends 75.
        $this->actingAs($this->subjectTeacher)->postJson($this->saveUrl($this->student), ['mark' => '60', 'base' => ''])->assertOk();

        $this->actingAs($this->subjectTeacher)
            ->postJson($this->saveUrl($this->student), ['mark' => '75', 'base' => ''])
            ->assertStatus(409)
            ->assertJson(['conflict' => true, 'mine' => '75', 'stored' => '60', 'stored_state' => 'saved', 'changed_by' => 'Subject Teacher']);
        $this->assertEquals(60, (float) $this->stored($this->student)->marks, 'nothing is overwritten silently');

        // Keeping one's own mark sends it again with the stored mark as the base.
        $this->actingAs($this->subjectTeacher)
            ->postJson($this->saveUrl($this->student), ['mark' => '75', 'base' => '60'])
            ->assertOk();
        $this->assertEquals(75, (float) $this->stored($this->student)->fresh()->marks);

        // The same mark from both devices is not a conflict.
        $this->actingAs($this->subjectTeacher)
            ->postJson($this->saveUrl($this->student), ['mark' => '75', 'base' => '40'])
            ->assertOk();
    }

    public function test_a_submitted_sheet_refuses_a_mark(): void
    {
        $this->actingAs($this->subjectTeacher)->postJson($this->saveUrl($this->student), ['mark' => '60', 'base' => ''])->assertOk();
        ExamMarksSubmission::create([
            'school_id' => $this->school->id, 'exam_id' => $this->exam->id, 'class_id' => $this->exam->section_id,
            'subject_id' => $this->exam->subject_id, 'teacher_id' => $this->subjectTeacher->id, 'status' => 'submitted', 'submitted_by' => $this->subjectTeacher->id,
            'submitted_at' => now(),
        ]);

        $this->actingAs($this->subjectTeacher)
            ->postJson($this->saveUrl($this->student), ['mark' => '61', 'base' => '60'])
            ->assertStatus(423)
            ->assertJson(['error' => 'locked']);
        $this->assertEquals(60, (float) $this->stored($this->student)->marks);
    }

    public function test_another_teacher_gets_403_and_another_schools_teacher_gets_404(): void
    {
        $this->actingAs($this->peerTeacher)
            ->postJson($this->saveUrl($this->student), ['mark' => '50', 'base' => ''])
            ->assertForbidden();

        $other = School::create([
            'name' => 'Other School '.uniqid(), 'slug' => 'other-'.uniqid(),
            'email' => uniqid().'@other.test', 'phone' => '555'.random_int(1000000, 9999999), 'status' => 1,
        ]);
        $outsider = User::factory()->create(['usergroup_id' => 5, 'school_id' => $other->id, 'name' => 'Outside Teacher']);
        $this->actingAs($outsider)
            ->postJson($this->saveUrl($this->student), ['mark' => '50', 'base' => ''])
            ->assertNotFound();
        $this->actingAs($outsider)
            ->getJson(route('teacher.exam.marks.learner.history', [$this->exam, $this->student->id]))
            ->assertNotFound();

        $this->assertNull($this->stored($this->student));
    }

    public function test_routine_entry_tells_admins_once_not_once_per_mark(): void
    {
        Event::fake([MarksUpdated::class]);

        $this->actingAs($this->subjectTeacher)->postJson($this->saveUrl($this->student), ['mark' => '60', 'base' => ''])->assertOk();
        $this->actingAs($this->subjectTeacher)->postJson($this->saveUrl($this->secondStudent), ['mark' => '70', 'base' => ''])->assertOk();
        $this->actingAs($this->subjectTeacher)->postJson($this->saveUrl($this->student), ['mark' => '65', 'base' => '60'])->assertOk();

        Event::assertDispatchedTimes(MarksUpdated::class, 1);
    }

    private function learner(StandardLink $link, AcademicYear $year, string $name, string $first, string $last, string $kls): User
    {
        $student = User::factory()->create([
            'usergroup_id' => 6,
            'school_id' => $this->school->id,
            'name' => $name,
            'status' => 'active',
            'registration_number' => $kls,
        ]);
        Userprofile::create([
            'user_id' => $student->id,
            'school_id' => $this->school->id,
            'usergroup_id' => 6,
            'firstname' => $first,
            'lastname' => $last,
            'status' => 'active',
        ]);
        StudentAcademic::create([
            'school_id' => $this->school->id,
            'academic_year_id' => $year->id,
            'user_id' => $student->id,
            'standardLink_id' => $link->id,
        ]);

        return $student;
    }
}
