<?php

namespace Tests\Feature\Results;

use App\Models\Academics\Marks;
use App\Models\StudentAcademic;
use App\Models\User;
use App\Services\Marks\MarkEntrySheet;
use App\Services\Results\ResultsQuery;
use App\Services\Results\ResultsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\ReleasedExam;
use Tests\Support\SyntheticClass;
use Tests\TestCase;

/**
 * A learner who joins the class after a sitting was released, and has no mark on it, does not count
 * on that sitting: its averages, positions and "out of" stay as released. A sitting that is not
 * released yet still lists everyone enrolled now.
 */
class LateEnrolmentLeavesReleasedSittingTest extends TestCase
{
    use RefreshDatabase;

    private SyntheticClass $class;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.timezone' => 'Africa/Kampala']);
        date_default_timezone_set('Africa/Kampala');
        Carbon::setTestNow(Carbon::parse('2026-11-20 10:00:00', 'Africa/Kampala'));
        $this->class = SyntheticClass::build(['learners' => 6, 'counting_sets' => [0, 1]]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        date_default_timezone_set('UTC');
        parent::tearDown();
    }

    private function typeId(int $set): int
    {
        return (int) reset($this->class->exams[$set])->exam_type_id;
    }

    /** @return array{ids: list<int>, rows: list<array>, summary: mixed} */
    private function sitting(int $set): array
    {
        $sheet = app(ResultsService::class)->sheet(new ResultsQuery(
            $this->class->school->id, $this->class->section->id, $this->class->term->id, examTypeId: $this->typeId($set),
        ));
        $rows = collect($sheet->students)->map(fn ($s) => [$s->studentId, $s->average, $s->total, $s->classPosition, $s->classOutOf])->sortBy(0)->values()->all();

        return ['ids' => array_column($rows, 0), 'rows' => $rows, 'summary' => json_encode($sheet->summary)];
    }

    private function enrol(string $name): User
    {
        $learner = User::factory()->create([
            'usergroup_id' => 6, 'school_id' => $this->class->school->id, 'name' => $name, 'status' => 'active',
        ]);
        StudentAcademic::create([
            'school_id' => $this->class->school->id, 'academic_year_id' => $this->class->year->id,
            'user_id' => $learner->id, 'standardLink_id' => $this->class->link->id,
        ]);

        return $learner;
    }

    public function test_a_learner_enrolled_after_release_does_not_change_the_released_sitting(): void
    {
        ReleasedExam::release(reset($this->class->exams[1]));
        $released = $this->sitting(1);

        Carbon::setTestNow(Carbon::parse('2026-12-08 09:00:00', 'Africa/Kampala'));
        $late = $this->enrol('Late Learner');

        $after = $this->sitting(1);
        $this->assertNotContains($late->id, $after['ids'], 'not counted as 0 on a sitting released before they joined');
        $this->assertSame($released['rows'], $after['rows'], 'averages, positions and out-of stay as released');
        $this->assertSame($released['summary'], $after['summary']);

        $this->assertContains($late->id, $this->sitting(0)['ids'], 'a sitting not yet released lists everyone enrolled now');
    }

    public function test_P4_the_teachers_sheet_for_a_released_sitting_leaves_a_late_learner_out(): void
    {
        $exam = reset($this->class->exams[1]);
        ReleasedExam::release($exam);
        $sheet = fn () => app(MarkEntrySheet::class)->build($exam->fresh(), $this->class->teacher, null);
        $released = $sheet();

        Carbon::setTestNow(Carbon::parse('2026-12-08 09:00:00', 'Africa/Kampala'));
        $late = $this->enrol('Late Learner');

        $after = $sheet();
        $this->assertNotContains($late->id, array_column($after['rows'], 'id'), 'not on the sheet of a sitting released before they joined');
        $this->assertSame($released['statusLine'], $after['statusLine'], 'the counts and average stay as released');

        $open = reset($this->class->exams[0]);
        $this->assertContains($late->id, array_column(app(MarkEntrySheet::class)->build($open->fresh(), $this->class->teacher, null)['rows'], 'id'),
            'a sitting not yet released lists everyone enrolled now');
    }

    public function test_a_learner_enrolled_before_release_still_counts_with_no_mark(): void
    {
        $early = $this->enrol('Early Learner');
        Carbon::setTestNow(Carbon::parse('2026-11-21 10:00:00', 'Africa/Kampala'));
        ReleasedExam::release(reset($this->class->exams[1]));

        $this->assertContains($early->id, $this->sitting(1)['ids']);
    }

    public function test_a_late_learner_who_has_a_mark_on_the_sitting_still_counts(): void
    {
        ReleasedExam::release(reset($this->class->exams[1]));
        Carbon::setTestNow(Carbon::parse('2026-12-08 09:00:00', 'Africa/Kampala'));
        $late = $this->enrol('Late With Mark');
        $exam = reset($this->class->exams[1]);
        Marks::create([
            'student_id' => $late->id, 'exam_id' => $exam->id, 'school_id' => $this->class->school->id,
            'subject_id' => $exam->subject_id, 'teacher_id' => $this->class->teacher->id, 'section_id' => $this->class->section->id,
            'marks' => 70, 'grade' => '', 'absent' => false,
        ]);

        $this->assertContains($late->id, $this->sitting(1)['ids']);
    }
}
