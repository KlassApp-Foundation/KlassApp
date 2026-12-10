<?php

namespace Tests\Feature\Promotion;

use App\Models\Academics\Exam;
use App\Http\Middleware\MustBePrivilege;
use App\Http\Middleware\VerifyCsrfToken;
use App\Models\AcademicYear;
use App\Models\Section;
use App\Models\StandardLink;
use App\Models\StudentAcademic;
use App\Models\StudentPromotionRules;
use App\Models\Userprofile;
use App\Services\Results\ResultsQuery;
use App\Services\Results\ResultsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\ReleasedExam;
use Tests\Support\SyntheticClass;
use Tests\TestCase;

/**
 * Promotion moves a class into the next academic year from a released sitting of the year's last
 * term, for any exam type: learners who meet the class's rule go to the next class, the rest repeat
 * the class, and the admin is told the real counts and who could not be moved.
 */
class ClassPromotionTest extends TestCase
{
    use RefreshDatabase;

    private SyntheticClass $class;

    private int $typeId;

    private Section $p6;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([VerifyCsrfToken::class, MustBePrivilege::class]);
        DB::table('usergroups')->insertOrIgnore([['id' => 3, 'name' => 'SchoolAdmin', 'created_at' => now(), 'updated_at' => now()]]);
        $this->class = SyntheticClass::build(['counting_sets' => [0, 1]]); // Primary Five: Beginning of Term and Mid Term, in Third Term
        Userprofile::create(['user_id' => $this->class->admin->id, 'school_id' => $this->class->school->id, 'usergroup_id' => 3, 'status' => 'active']);
        $this->typeId = (int) reset($this->class->exams[1])->exam_type_id; // Mid Term, not an "End Of Year" type
        $this->p6 = Section::create(['school_id' => $this->class->school->id, 'name' => 'P.6', 'status' => 1]);
        StandardLink::create([
            'school_id' => $this->class->school->id, 'academic_year_id' => $this->class->year->id, 'standard_id' => $this->class->standard->id,
            'section_id' => $this->p6->id, 'stream' => 'A', 'status' => 1,
        ]);
    }

    private function nextYear(): AcademicYear
    {
        return AcademicYear::create([
            'school_id' => $this->class->school->id, 'name' => '2027', 'description' => 'Next year',
            'start_date' => '2027-01-01', 'end_date' => '2027-12-31', 'status' => 2,
        ]);
    }

    private function release(): void
    {
        ReleasedExam::release(reset($this->class->exams[1]));
    }

    private function promote()
    {
        return $this->actingAs($this->class->admin)->post('/admin/promotion', [
            'sectionId' => $this->class->section->id, 'termId' => $this->class->term->id, 'examTypeId' => $this->typeId,
        ]);
    }

    /** @return array<int, StudentAcademic> */
    private function rows(): array
    {
        return StudentAcademic::query()->where('school_id', $this->class->school->id)->with('standardLink.section')->get()->keyBy('user_id')->all();
    }

    public function test_promotion_moves_every_learner_to_the_next_class_for_next_year_and_says_how_many(): void
    {
        $next = $this->nextYear();
        $this->release();
        $count = count($this->class->learners);

        $this->promote()->assertSessionHas('successmessage', fn ($m) => str_contains($m, "{$count} learners promoted to P.6 for 2027."));

        foreach ($this->rows() as $row) {
            $this->assertSame($next->id, (int) $row->academic_year_id);
            $this->assertSame('P.6', $row->standardLink->section->name);
            $this->assertSame('A', $row->standardLink->stream, 'the learner keeps their stream name');
            $this->assertSame($next->id, (int) $row->standardLink->academic_year_id);
        }
        $this->assertSame(1, StandardLink::query()->where('academic_year_id', $next->id)->count(), 'one P.6 A stream is created for 2027');
        $this->assertSame($count, DB::table('promotions')->where('status', 1)->count(), 'each move is recorded');
    }

    public function test_learners_below_the_rule_repeat_the_class_and_the_counts_are_real(): void
    {
        $next = $this->nextYear();
        $this->release();
        StudentPromotionRules::create([
            'school_id' => $this->class->school->id, 'standard_id' => $this->class->standard->id,
            'section_id' => $this->class->section->id, 'rule_type' => 'average', 'min_average' => 60,
        ]);
        $sheet = app(ResultsService::class)->sheet(new ResultsQuery($this->class->school->id, $this->class->section->id, $this->class->term->id, examTypeId: $this->typeId));
        $above = collect($sheet->students)->filter(fn ($s) => $s->average !== null && $s->average >= 60)->pluck('studentId')->all();
        $below = collect($sheet->students)->filter(fn ($s) => $s->average !== null && $s->average < 60)->pluck('studentId')->all();
        $this->assertNotEmpty($above);
        $this->assertNotEmpty($below);

        $this->promote()->assertSessionHas('successmessage', fn ($m) => str_contains($m, count($above).' learner')
            && str_contains($m, count($below) === 1 ? '1 learner repeats Primary Five in 2027' : count($below).' learners repeat Primary Five in 2027'));

        $rows = $this->rows();
        foreach ($above as $id) {
            $this->assertSame('P.6', $rows[$id]->standardLink->section->name);
        }
        foreach ($below as $id) {
            $this->assertSame('Primary Five', $rows[$id]->standardLink->section->name);
            $this->assertSame($next->id, (int) $rows[$id]->academic_year_id);
        }
    }

    public function test_promotion_waits_for_released_marks_and_for_the_next_year(): void
    {
        $before = collect($this->rows())->map(fn ($row) => [$row->academic_year_id, $row->standardLink_id])->all();

        $this->promote()->assertSessionHas('failmessage', fn ($m) => str_contains($m, 'Add the next academic year first'));
        $this->nextYear();
        $this->promote()->assertSessionHas('failmessage', fn ($m) => str_contains($m, 'Release these marks first'));

        $this->assertSame($before, collect($this->rows())->map(fn ($row) => [$row->academic_year_id, $row->standardLink_id])->all(), 'nobody moved');
    }

    public function test_the_top_class_is_not_moved_and_the_reason_is_given(): void
    {
        $this->nextYear();
        $this->release();
        $this->class->section->update(['name' => 'Primary Seven']);

        $this->promote()->assertSessionHas('failmessage', fn ($m) => str_contains($m, 'were not moved')
            && str_contains($m, 'Primary Seven is the top class, so there is no next class'));
        $this->assertSame([$this->class->year->id], collect($this->rows())->pluck('academic_year_id')->map(fn ($id) => (int) $id)->unique()->values()->all());
    }

    public function test_a_next_class_with_no_stream_is_named_and_nobody_is_moved_there(): void
    {
        $this->nextYear();
        $this->release();
        StandardLink::query()->where('section_id', $this->p6->id)->delete();

        $this->promote()->assertSessionHas('failmessage', fn ($m) => str_contains($m, '76 learners were not moved (PUPIL 001, PUPIL 002, PUPIL 003, PUPIL 004, PUPIL 005 and 71 more): P.6 has no stream yet. Add a P.6 stream in Classes first.'));
        $this->assertSame([$this->class->year->id], collect($this->rows())->pluck('academic_year_id')->map(fn ($id) => (int) $id)->unique()->values()->all());
    }

    public function test_released_results_of_the_old_year_do_not_change_after_promotion(): void
    {
        $this->nextYear();
        $this->release();
        // One learner has no mark in the sitting: they still count on it after they move.
        $unmarked = array_values($this->class->learners)[0];
        DB::table('marks')->where('student_id', $unmarked->id)->delete();
        $query = new ResultsQuery($this->class->school->id, $this->class->section->id, $this->class->term->id, examTypeId: $this->typeId);
        $shape = fn () => collect(app(ResultsService::class)->sheet($query)->students)
            ->map(fn ($s) => [$s->studentId, $s->average, $s->aggregate, $s->classPosition])->sortBy(0)->values()->all();
        $before = $shape();

        $this->promote()->assertSessionHas('successmessage');

        $this->assertContains($unmarked->id, array_column($before, 0));
        $this->assertSame($before, $shape());
    }

    public function test_P1_promotion_keeps_this_years_class_and_adds_next_years(): void
    {
        $next = $this->nextYear();
        $this->release();
        $year = (int) $this->class->year->id;
        $before = StudentAcademic::query()->where('school_id', $this->class->school->id)->where('academic_year_id', $year)
            ->orderBy('user_id')->get(['id', 'user_id', 'standardLink_id'])->toArray();
        $this->assertNotEmpty($before);

        $this->promote()->assertSessionHas('successmessage');

        $after = StudentAcademic::query()->where('school_id', $this->class->school->id)->where('academic_year_id', $year)
            ->orderBy('user_id')->get(['id', 'user_id', 'standardLink_id'])->toArray();
        $this->assertSame($before, $after, 'this year\'s rows, and so its roster, stay as they were');
        $this->assertSame(count($before), StudentAcademic::query()->where('school_id', $this->class->school->id)
            ->where('academic_year_id', $next->id)->count(), 'each learner has one row for next year');
    }

    public function test_promotion_waits_for_the_final_sitting_of_the_last_term_not_mid_term(): void
    {
        $this->nextYear();
        $this->release(); // Mid Term released
        $mid = reset($this->class->exams[1]);
        $eotType = DB::table('exam_types')->insertGetId([
            'name' => 'End of Term', 'code' => 'EOTX', 'contributes_to_report_total' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $eot = Exam::withoutEvents(fn () => Exam::create([
            'school_id' => $mid->school_id, 'standard_id' => $mid->standard_id, 'section_id' => $mid->section_id,
            'subject_id' => $mid->subject_id, 'teacher_id' => $mid->teacher_id, 'exam_type_id' => $eotType,
            'academic_term_id' => $mid->academic_term_id, 'academic_year_id' => $mid->academic_year_id,
            'scheduled_at' => '2026-11-16 09:00:00', 'status' => 'submitted',
        ]));
        $before = collect($this->rows())->map(fn ($row) => [$row->academic_year_id, $row->standardLink_id])->all();

        $sheet = '/admin/marks/filter?'.http_build_query(['class' => $this->class->section->id, 'term' => $this->class->term->id, 'examType' => $this->typeId]);
        $this->actingAs($this->class->admin)->get($sheet)->assertOk()
            ->assertDontSee('data-testid="promotion-panel"', false)->assertDontSee('Finalize Promotion');
        $this->promote()->assertSessionHas('failmessage', fn ($m) => str_contains($m, 'Promotion runs from End of Term, the last sitting of Third Term.'));
        $this->assertSame($before, collect($this->rows())->map(fn ($row) => [$row->academic_year_id, $row->standardLink_id])->all(), 'nobody moved from Mid Term');

        ReleasedExam::release($eot);
        $this->typeId = $eotType;
        $eotSheet = '/admin/marks/filter?'.http_build_query(['class' => $this->class->section->id, 'term' => $this->class->term->id, 'examType' => $eotType]);
        $this->actingAs($this->class->admin)->get($eotSheet)->assertOk()->assertSee('Finalize Promotion');
        $this->promote()->assertSessionHas('successmessage');
    }

    public function test_promoting_twice_moves_nobody_the_second_time(): void
    {
        $this->nextYear();
        $this->release();
        $this->promote();

        $this->promote()->assertSessionHas('failmessage', 'No learners are left in Primary Five to promote. They may already be in 2027.');
    }

    public function test_the_last_terms_sheet_offers_promotion_for_any_exam_type_once_released(): void
    {
        $url = '/admin/marks/filter?'.http_build_query(['class' => $this->class->section->id, 'term' => $this->class->term->id, 'examType' => $this->typeId]);

        $this->actingAs($this->class->admin)->get($url)->assertOk()
            ->assertSee('data-testid="promotion-needs-release"', false)
            ->assertDontSee('Finalize Promotion');

        $this->release();
        $this->actingAs($this->class->admin)->get($url)->assertOk()
            ->assertSee('data-testid="promotion-panel"', false)
            ->assertSee('Finalize Promotion')
            ->assertSee('name="examTypeId" value="'.$this->typeId.'"', false);
    }

    public function test_a_class_release_anchored_on_another_classs_exam_shows_released_on_the_sheet(): void
    {
        // The release form lists one exam per sitting, so a class release can be stored on another
        // class's exam of the same sitting. The gate and the lock match by sitting and class; the
        // sheet must too, or it says the marks are still coming in and promotion is never offered.
        $mid = reset($this->class->exams[1]);
        $otherClassExam = Exam::withoutEvents(fn () => Exam::create([
            'school_id' => $this->class->school->id, 'standard_id' => $this->class->standard->id, 'section_id' => $this->p6->id,
            'subject_id' => $mid->subject_id, 'teacher_id' => $mid->teacher_id, 'exam_type_id' => $mid->exam_type_id,
            'academic_term_id' => $mid->academic_term_id, 'academic_year_id' => $mid->academic_year_id,
            'scheduled_at' => $mid->scheduled_at, 'status' => 'submitted',
        ]));
        ReleasedExam::release($otherClassExam, 'class', (int) $this->class->link->id);

        $url = '/admin/marks/filter?'.http_build_query(['class' => $this->class->section->id, 'term' => $this->class->term->id, 'examType' => $this->typeId]);
        $this->actingAs($this->class->admin)->get($url)->assertOk()
            ->assertDontSee('data-testid="promotion-needs-release"', false)
            ->assertSee('Finalize Promotion');
    }

    public function test_the_old_years_sheet_lists_only_its_own_streams_after_promotion(): void
    {
        $this->nextYear();
        $this->release();
        $this->promote();
        StandardLink::create([
            'school_id' => $this->class->school->id, 'academic_year_id' => AcademicYear::where('name', '2027')->value('id'),
            'standard_id' => $this->class->standard->id, 'section_id' => $this->class->section->id, 'stream' => 'B', 'status' => 1,
        ]);

        $streams = $this->actingAs($this->class->admin)
            ->get('/admin/marks/filter?'.http_build_query(['class' => $this->class->section->id, 'term' => $this->class->term->id, 'examType' => $this->typeId]))
            ->assertOk()->viewData('streams');

        $this->assertSame([$this->class->link->id], $streams->pluck('id')->all());
    }
}
