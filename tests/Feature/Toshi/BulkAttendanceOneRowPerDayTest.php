<?php

namespace Tests\Feature\Toshi;

use App\AiAgents\Tools\RecordBulkAttendanceTool;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\School;
use App\Models\Section;
use App\Models\Standard;
use App\Models\StandardLink;
use App\Models\StudentAcademic;
use App\Models\User;
use App\Services\Toshi\WriteContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Laravel\Ai\Tools\Request;
use Tests\TestCase;

/**
 * Recording attendance through Toshi's class tool keeps one row per student, date and session,
 * and files it under the student's class for the current year.
 */
class BulkAttendanceOneRowPerDayTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $admin;

    private User $student;

    private StandardLink $lastYearClass;

    private StandardLink $thisYearClass;

    private AcademicYear $thisYear;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('usergroups')->upsert([
            ['id' => 3, 'name' => 'schooladmin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 6, 'name' => 'student', 'created_at' => now(), 'updated_at' => now()],
        ], 'id');
        $this->school = School::create([
            'name' => 'One Row School', 'slug' => 'one-row-'.uniqid(), 'email' => 'or-'.uniqid().'@t.sch.ug',
            'phone' => '070'.random_int(1000000, 9999999), 'status' => 1, 'registration_country' => 'Uganda',
        ]);
        $lastYear = AcademicYear::create([
            'school_id' => $this->school->id, 'name' => (string) (now()->year - 1), 'description' => 'Last year',
            'start_date' => now()->subMonths(14), 'end_date' => now()->subMonths(3), 'status' => 0,
        ]);
        $this->thisYear = AcademicYear::create([
            'school_id' => $this->school->id, 'name' => (string) now()->year, 'description' => 'Current Academic Year',
            'start_date' => now()->subMonths(2), 'end_date' => now()->addMonths(6), 'status' => 1,
        ]);
        Cache::flush();

        $this->admin = User::factory()->create(['usergroup_id' => 3, 'school_id' => $this->school->id, 'email' => 'or.admin@t.sch.ug']);
        $standard = Standard::create(['school_id' => $this->school->id, 'name' => 'primary', 'order' => 1, 'status' => 1]);
        $class = fn (AcademicYear $year, string $name) => StandardLink::create([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'standard_id' => $standard->id,
            'section_id' => Section::create(['school_id' => $this->school->id, 'name' => $name, 'status' => 1])->id,
            'stream' => 'A', 'status' => 1,
        ]);
        $this->lastYearClass = $class($lastYear, 'OR P3');
        $this->thisYearClass = $class($this->thisYear, 'OR P4');

        $this->student = User::factory()->create(['usergroup_id' => 6, 'school_id' => $this->school->id, 'name' => 'Promoted Pupil', 'email' => 'or.pupil@t.sch.ug']);
        // Last year's enrolment is the older row, so a lookup without the year finds it first.
        StudentAcademic::create(['school_id' => $this->school->id, 'academic_year_id' => $lastYear->id, 'user_id' => $this->student->id, 'standardLink_id' => $this->lastYearClass->id]);
        StudentAcademic::create(['school_id' => $this->school->id, 'academic_year_id' => $this->thisYear->id, 'user_id' => $this->student->id, 'standardLink_id' => $this->thisYearClass->id]);

        $this->actingAs($this->admin);
    }

    private function record(string $status, string $date): string
    {
        return (new RecordBulkAttendanceTool)->handle(
            new Request(['students' => [['student' => 'Promoted Pupil', 'date' => $date, 'status' => $status]]]),
            WriteContext::confirmed('toolRecordBulkAttendance', [], $this->admin),
        );
    }

    /** The confirm card Toshi would show for this request, as AgentToshi stores it. */
    private function ask(string $status, string $date): array
    {
        $reply = (new RecordBulkAttendanceTool)->handle(
            new Request(['students' => [['student' => 'Promoted Pupil', 'date' => $date, 'status' => $status]]]),
        );
        $card = json_decode($reply, true);
        $this->assertTrue($card['__tier2_confirm'] ?? false, 'Toshi asks before writing: '.$reply);

        return $card;
    }

    /** Pressing Confirm on a card: the stored arguments run again with a confirmed context. */
    private function confirm(array $card): string
    {
        return (new RecordBulkAttendanceTool)->handle(
            new Request($card['args']),
            WriteContext::confirmed($card['tool'], $card['args'], $this->admin),
        );
    }

    private function teacherMarked(string $date, string $word): void
    {
        Attendance::create([
            'school_id' => $this->school->id, 'user_id' => $this->student->id, 'date' => $date, 'session' => 'forenoon',
            'status' => $word === 'absent' ? 0 : 1, 'remarks' => $word, 'academic_year_id' => $this->thisYear->id,
            'standardLink_id' => $this->thisYearClass->id, 'recorded_by' => $this->admin->id,
        ]);
    }

    public function test_confirming_the_card_records_the_attendance(): void
    {
        $date = now()->toDateString();

        $this->assertStringContainsString('Attendance recorded for 1 student(s)', $this->confirm($this->ask('present', $date)));
        $this->assertCount(1, $this->rows($date));
    }

    public function test_an_existing_mark_is_shown_and_only_changed_after_confirming(): void
    {
        $date = now()->toDateString();
        $this->teacherMarked($date, 'absent');

        $card = $this->ask('present', $date);
        $this->assertStringContainsString('Promoted Pupil is already marked absent', $card['preview']);
        $this->assertSame(0, (int) $this->rows($date)->first()->status, 'nothing changes before Confirm');

        $this->assertStringContainsString('Attendance recorded for 1 student(s)', $this->confirm($card));
        $this->assertCount(1, $this->rows($date));
        $this->assertSame('present', $this->rows($date)->first()->remarks);
    }

    public function test_a_mark_made_after_the_card_was_shown_is_not_overwritten(): void
    {
        $date = now()->toDateString();

        $card = $this->ask('present', $date);
        $this->teacherMarked($date, 'absent');

        $reply = $this->confirm($card);
        $again = json_decode($reply, true);
        $this->assertTrue($again['__tier2_confirm'] ?? false, 'Toshi asks again: '.$reply);
        $this->assertStringContainsString('Promoted Pupil is already marked absent', $again['preview']);
        $this->assertSame('absent', $this->rows($date)->first()->remarks, 'the teacher\'s mark stays');
    }

    private function rows(string $date)
    {
        return Attendance::where('school_id', $this->school->id)->where('user_id', $this->student->id)->whereDate('date', $date)->get();
    }

    public function test_recording_a_student_again_for_the_same_date_keeps_one_row(): void
    {
        $date = now()->toDateString();

        $this->assertStringContainsString('Attendance recorded for 1 student(s)', $this->confirm($this->ask('absent', $date)));
        $this->assertStringContainsString('Attendance recorded for 1 student(s)', $this->confirm($this->ask('present', $date)));

        $rows = $this->rows($date);
        $this->assertCount(1, $rows, 'one row for the student and date');
        $this->assertSame(1, (int) $rows->first()->status, 'the latest status is kept');
        $this->assertSame('present', $rows->first()->remarks);
    }

    public function test_attendance_is_filed_under_this_years_class(): void
    {
        $date = now()->toDateString();

        $this->record('present', $date);

        $row = $this->rows($date)->first();
        $this->assertNotNull($row);
        $this->assertSame($this->thisYearClass->id, (int) $row->standardLink_id, "this year's class, not last year's");
        $this->assertSame($this->thisYear->id, (int) $row->academic_year_id);
    }
}
