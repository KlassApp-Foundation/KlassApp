<?php

namespace Tests\Feature\Exams;

use App\Http\Middleware\MustBePrivilege;
use App\Http\Middleware\MustBeTeacher;
use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Academics\Exam;
use App\Models\Academics\ExamMarksSubmission;
use App\Models\Academics\ExamSet;
use App\Models\Academics\ExamType;
use App\Models\Academics\Marks;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\MarksRelease;
use App\Models\School;
use App\Models\Section;
use App\Models\Standard;
use App\Models\Subject;
use App\Models\Teacherlink;
use App\Models\User;
use App\Models\Userprofile;
use App\Services\Academics\ExamSetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Exam sets (boards X1 and X2): one exam set is one exam type in one term. Covers the counting,
 * the status, owner decision D18 (dates may overlap only for sets that share no class) and D19
 * (a set can be removed only before any mark), and who may see and change a set.
 */
class ExamSetOverviewTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private AcademicYear $year;

    private AcademicTerm $term;

    private Standard $standard;

    private Section $p1;

    private Section $p2;

    private Section $p3;

    private User $admin;

    private User $teacher;

    private User $classTeacher;

    private User $student;

    private ExamType $bot;

    private ExamType $mid;

    private ExamType $eot;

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
        ]);

        $this->school = School::create([
            'name' => 'Hillside Sets', 'slug' => 'hillside-sets', 'email' => 'sets@test.ug',
            'phone' => '0700000021', 'status' => 1,
        ]);
        $this->year = AcademicYear::create([
            'school_id' => $this->school->id, 'name' => '2026', 'description' => 'Current',
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 1,
        ]);
        $this->term = AcademicTerm::create([
            'school_id' => $this->school->id, 'academic_year_id' => $this->year->id,
            'name' => 'Term 3', 'status' => 'current', 'starts_on' => '2026-09-01', 'ends_on' => '2026-12-11',
        ]);
        $this->standard = Standard::create([
            'school_id' => $this->school->id, 'name' => 'primary', 'order' => 2, 'status' => 1,
        ]);
        $this->p1 = Section::create(['school_id' => $this->school->id, 'name' => 'P.1', 'status' => 1]);
        $this->p2 = Section::create(['school_id' => $this->school->id, 'name' => 'P.2', 'status' => 1]);
        $this->p3 = Section::create(['school_id' => $this->school->id, 'name' => 'P.3', 'status' => 1]);

        $this->admin = $this->makeUser(3, 'Set Admin');
        $this->teacher = $this->makeUser(5, 'Subject Teacher');
        $this->classTeacher = $this->makeUser(5, 'Class Head');
        $this->student = $this->makeUser(6, 'Pupil One');

        foreach ([$this->p1, $this->p2, $this->p3] as $section) {
            $link = (int) DB::table('standards_link')->insertGetId([
                'school_id' => $this->school->id, 'academic_year_id' => $this->year->id,
                'standard_id' => $this->standard->id, 'section_id' => $section->id,
                'class_teacher_id' => $section->is($this->p1) ? $this->classTeacher->id : null, 'status' => 1,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach (['Mathematics', 'English'] as $name) {
                $subject = Subject::create([
                    'school_id' => $this->school->id, 'academic_year_id' => $this->year->id,
                    'standard_id' => $this->standard->id, 'section_id' => $section->id,
                    'name' => $name, 'code' => substr($name, 0, 3).$section->id, 'type' => 'core', 'status' => 1,
                ]);
                Teacherlink::create([
                    'school_id' => $this->school->id, 'academic_year_id' => $this->year->id,
                    'standardLink_id' => $link, 'subject_id' => $subject->id, 'teacher_id' => $this->teacher->id,
                ]);
            }
        }

        $this->bot = ExamType::create(['name' => 'Beginning of Term', 'code' => 'BOT', 'contributes_to_report_total' => false]);
        $this->mid = ExamType::create(['name' => 'Mid Term', 'code' => 'MOT', 'contributes_to_report_total' => false]);
        $this->eot = ExamType::create(['name' => 'End of Term', 'code' => 'EOT', 'contributes_to_report_total' => true]);

        $service = app(ExamSetService::class);
        $service->create($this->school, $this->term, [$this->mid->id], [$this->p1->id, $this->p2->id], $this->admin);
        $service->create($this->school, $this->term, [$this->eot->id], [$this->p1->id], $this->admin);
        $service->create($this->school, $this->term, [$this->bot->id], [$this->p3->id], $this->admin);
    }

    public function test_the_list_has_one_row_per_exam_type_in_the_term(): void
    {
        $this->assertSame(1, ExamSet::query()->where('school_id', $this->school->id)->where('exam_type_id', $this->mid->id)->count());

        $html = $this->actingAs($this->admin)
            ->get(route('admin.exam-sets.index', ['term' => $this->term->id]))
            ->assertOk()
            ->assertSee('3 exam sets · 3 not started', false)
            ->assertSee('Add exam set', false)
            ->getContent();

        $this->assertSame(3, substr_count($html, 'data-testid="exam-set-row"'));
        foreach ([$this->bot, $this->mid, $this->eot] as $type) {
            $this->assertStringContainsString(route('admin.exam-sets.show', ['term' => $this->term->id, 'type' => $type->id]), $html);
        }
    }

    public function test_the_set_page_counts_each_subject_result_once(): void
    {
        $exams = $this->examsOf($this->mid);
        $this->assertCount(4, $exams, 'Mid Term: two classes, two subjects each');

        $this->mark($exams[0], 70);
        $this->submit($exams[1], 'submitted');
        $this->submit($exams[2], 'locked', 'approved');

        $this->actingAs($this->admin)
            ->get(route('admin.exam-sets.show', ['term' => $this->term->id, 'type' => $this->mid->id]))
            ->assertOk()
            ->assertSee('1 of 4 subject results approved · 1 waiting for approval · 1 being entered · 1 not started', false)
            ->assertSee('data-testid="exam-set-status">Open<', false)
            ->assertSee('Class Head', false)
            ->assertSee('No class teacher', false);
    }

    public function test_a_set_is_released_when_every_class_is_released(): void
    {
        $exam = $this->examsOf($this->eot)[0];
        $this->submit($exam, 'locked', 'approved');
        MarksRelease::create([
            'school_id' => $this->school->id, 'exam_id' => $exam->id, 'scope' => 'school',
            'status' => MarksRelease::STATUS_RELEASED, 'released_at' => '2026-12-05 09:00:00', 'scheduled_at' => '2026-12-05 09:00:00',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.exam-sets.index', ['term' => $this->term->id]))
            ->assertOk()
            ->assertSee('1 released', false)
            ->assertSee('released 5 December', false);
    }

    public function test_dates_may_overlap_only_when_the_sets_share_no_class(): void
    {
        $this->actingAs($this->admin)
            ->patch(route('admin.exam-sets.dates', ['term' => $this->term->id, 'type' => $this->mid->id]), [
                'starts_on' => '2026-11-16', 'ends_on' => '2026-11-27',
            ])
            ->assertRedirect(route('admin.exam-sets.show', ['term' => $this->term->id, 'type' => $this->mid->id]))
            ->assertSessionHas('successmessage', 'Mid Term runs 16 to 27 November 2026.');

        $this->actingAs($this->admin)
            ->from(route('admin.exam-sets.show', ['term' => $this->term->id, 'type' => $this->eot->id]))
            ->patch(route('admin.exam-sets.dates', ['term' => $this->term->id, 'type' => $this->eot->id]), [
                'starts_on' => '2026-11-25', 'ends_on' => '2026-12-04',
            ])
            ->assertSessionHasErrorsIn('dates', [
                'ends_on' => 'End of Term would overlap Mid Term, 16 to 27 November 2026, and they share 1 class. Choose a start date after 27 November.',
            ]);
        $this->assertNull(ExamSet::query()->where('school_id', $this->school->id)->where('exam_type_id', $this->eot->id)->value('starts_on'));

        $this->actingAs($this->admin)
            ->patch(route('admin.exam-sets.dates', ['term' => $this->term->id, 'type' => $this->bot->id]), [
                'starts_on' => '2026-11-20', 'ends_on' => '2026-11-24',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('successmessage', 'Beginning of Term runs 20 to 24 November 2026.');

        $this->actingAs($this->admin)
            ->patch(route('admin.exam-sets.dates', ['term' => $this->term->id, 'type' => $this->eot->id]), [
                'starts_on' => '2026-12-07', 'ends_on' => '2026-12-11',
            ])
            ->assertSessionHasNoErrors();
        $this->assertSame('2026-12-07', ExamSet::query()->where('school_id', $this->school->id)->where('exam_type_id', $this->eot->id)->first()->starts_on->toDateString());
    }

    public function test_an_end_date_before_the_start_is_refused(): void
    {
        $this->actingAs($this->admin)
            ->patch(route('admin.exam-sets.dates', ['term' => $this->term->id, 'type' => $this->mid->id]), [
                'starts_on' => '2026-11-27', 'ends_on' => '2026-11-16',
            ])
            ->assertSessionHasErrorsIn('dates', ['ends_on' => 'The end date is before the start date.']);
    }

    public function test_a_set_with_no_marks_can_be_removed(): void
    {
        $ids = $this->examsOf($this->bot)->pluck('id')->all();

        $this->actingAs($this->admin)
            ->delete(route('admin.exam-sets.destroy', ['term' => $this->term->id, 'type' => $this->bot->id]))
            ->assertRedirect(route('admin.exam-sets.index', ['term' => $this->term->id]))
            ->assertSessionHas('successmessage', 'Beginning of Term removed. Term 3 2026 has 2 exam sets.');

        $this->assertSame(0, Exam::query()->whereIn('id', $ids)->count());
    }

    public function test_an_absent_mark_stops_a_set_being_removed(): void
    {
        $exam = $this->examsOf($this->bot)[0];
        Marks::create([
            'student_id' => $this->student->id, 'subject_id' => $exam->subject_id, 'section_id' => $exam->section_id,
            'exam_id' => $exam->id, 'teacher_id' => $this->teacher->id, 'school_id' => $this->school->id,
            'marks' => null, 'grade' => 'AB', 'absent' => 1,
        ]);

        $this->assertRefused($this->bot);
    }

    public function test_a_submission_stops_a_set_being_removed(): void
    {
        $this->submit($this->examsOf($this->bot)[0], 'draft');

        $this->assertRefused($this->bot);
    }

    public function test_a_release_stops_a_set_being_removed_but_a_cancelled_one_does_not(): void
    {
        $exam = $this->examsOf($this->bot)[0];
        $release = MarksRelease::create([
            'school_id' => $this->school->id, 'exam_id' => $exam->id, 'scope' => 'school',
            'status' => MarksRelease::STATUS_SCHEDULED, 'scheduled_at' => '2026-12-20 09:00:00',
        ]);

        $this->assertRefused($this->bot);

        $release->update(['status' => MarksRelease::STATUS_CANCELLED]);
        $this->actingAs($this->admin)
            ->delete(route('admin.exam-sets.destroy', ['term' => $this->term->id, 'type' => $this->bot->id]))
            ->assertRedirect(route('admin.exam-sets.index', ['term' => $this->term->id]));
    }

    public function test_the_remove_dialog_names_why_a_set_cannot_be_removed(): void
    {
        $this->mark($this->examsOf($this->mid)[0], 55);

        $this->actingAs($this->admin)
            ->get(route('admin.exam-sets.show', ['term' => $this->term->id, 'type' => $this->mid->id, 'dialog' => 'remove']))
            ->assertOk()
            ->assertSee("Mid Term can't be removed", false)
            ->assertSee('It holds marks for 1 subject result.', false)
            ->assertDontSee('data-testid="exam-set-remove-confirm"', false);
    }

    public function test_another_schools_admin_gets_404(): void
    {
        $other = School::create([
            'name' => 'Other Sets', 'slug' => 'other-sets', 'email' => 'other-sets@test.ug',
            'phone' => '0700000022', 'status' => 1,
        ]);
        AcademicYear::create([
            'school_id' => $other->id, 'name' => '2026', 'description' => 'Current',
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 1,
        ]);
        $outsider = User::create([
            'school_id' => $other->id, 'usergroup_id' => 3, 'name' => 'Other Admin',
            'email' => 'other-sets-'.uniqid().'@test.ug', 'password' => bcrypt('secret'),
        ]);
        $params = ['term' => $this->term->id, 'type' => $this->bot->id];

        $this->actingAs($outsider)->get(route('admin.exam-sets.show', $params))->assertNotFound();
        $this->actingAs($outsider)->patch(route('admin.exam-sets.dates', $params), ['starts_on' => '2026-11-01', 'ends_on' => '2026-11-02'])->assertNotFound();
        $this->actingAs($outsider)->delete(route('admin.exam-sets.destroy', $params))->assertNotFound();
        $this->assertSame(2, $this->examsOf($this->bot)->count());
    }

    public function test_a_class_teacher_sees_their_class_only_and_cannot_change_a_set(): void
    {
        $this->mark($this->examsOf($this->mid)[0], 61);

        $html = $this->actingAs($this->classTeacher)
            ->get(route('teacher.exam-sets.show', ['term' => $this->term->id, 'type' => $this->mid->id]))
            ->assertOk()
            ->getContent();
        $this->assertSame(1, substr_count($html, 'data-testid="exam-set-class-row"'));
        $this->assertStringNotContainsString('data-testid="exam-set-change-dates"', $html);
        $this->assertStringNotContainsString('>P.2<', $html);

        $this->actingAs($this->classTeacher)
            ->get(route('teacher.exam-sets.show', ['term' => $this->term->id, 'type' => $this->bot->id]))
            ->assertNotFound();

        $params = ['term' => $this->term->id, 'type' => $this->mid->id];
        $count = $this->examsOf($this->mid)->count();
        $this->assertFalse($this->actingAs($this->classTeacher)->patch(route('admin.exam-sets.dates', $params), ['starts_on' => '2026-11-01', 'ends_on' => '2026-11-02'])->isSuccessful());
        $this->assertFalse($this->actingAs($this->classTeacher)->delete(route('admin.exam-sets.destroy', $params))->isSuccessful());
        $this->assertNull(ExamSet::query()->where('school_id', $this->school->id)->where('exam_type_id', $this->mid->id)->value('starts_on'));
        $this->assertSame($count, $this->examsOf($this->mid)->count());
    }

    public function test_an_old_set_link_goes_to_the_set_page(): void
    {
        $setId = (int) $this->examsOf($this->eot)[0]->exam_set_id;

        $this->actingAs($this->admin)
            ->get(route('admin.exam-sets.legacy', ['batch' => $setId]))
            ->assertRedirect(route('admin.exam-sets.show', ['term' => $this->term->id, 'type' => $this->eot->id]));
    }

    /** @return \Illuminate\Support\Collection<int, Exam> */
    private function examsOf(ExamType $type)
    {
        return Exam::query()
            ->where('school_id', $this->school->id)
            ->where('academic_term_id', $this->term->id)
            ->where('exam_type_id', $type->id)
            ->orderBy('section_id')->orderBy('subject_id')
            ->get();
    }

    private function assertRefused(ExamType $type): void
    {
        $count = $this->examsOf($type)->count();

        $this->actingAs($this->admin)
            ->delete(route('admin.exam-sets.destroy', ['term' => $this->term->id, 'type' => $type->id]))
            ->assertRedirect(route('admin.exam-sets.show', ['term' => $this->term->id, 'type' => $type->id]))
            ->assertSessionHas('failmessage');

        $this->assertSame($count, $this->examsOf($type)->count());
    }

    private function mark(Exam $exam, int $value): void
    {
        Marks::create([
            'student_id' => $this->student->id, 'subject_id' => $exam->subject_id, 'section_id' => $exam->section_id,
            'exam_id' => $exam->id, 'teacher_id' => $this->teacher->id, 'school_id' => $this->school->id,
            'marks' => $value, 'grade' => 'C',
        ]);
    }

    private function submit(Exam $exam, string $status, ?string $approval = null): void
    {
        $submission = ExamMarksSubmission::create([
            'school_id' => $this->school->id, 'exam_id' => $exam->id, 'class_id' => $exam->section_id,
            'subject_id' => $exam->subject_id, 'teacher_id' => $this->teacher->id, 'status' => $status,
        ]);
        if ($approval !== null) {
            $submission->forceFill(['approval_status' => $approval])->save();
        }
    }

    private function makeUser(int $group, string $name): User
    {
        $user = User::create([
            'school_id' => $this->school->id, 'usergroup_id' => $group, 'name' => $name,
            'email' => strtolower(str_replace(' ', '.', $name)).'-'.uniqid().'@test.ug',
            'password' => bcrypt('secret'),
        ]);
        Userprofile::create([
            'school_id' => $this->school->id, 'user_id' => $user->id, 'usergroup_id' => $group,
            'firstname' => $name, 'lastname' => 'User',
        ]);

        return $user;
    }
}
