<?php

namespace Tests\Feature\Toshi;

use App\AiAgents\Tools\RecordAttendanceTool;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\School;
use App\Models\Section;
use App\Models\Standard;
use App\Models\StandardLink;
use App\Models\StudentAcademic;
use App\Models\User;
use App\Services\Toshi\WriteContext;
use App\Services\ToshiActionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Laravel\Ai\Tools\Request;
use Tests\TestCase;

/**
 * Recording one student's attendance through Toshi saves a session the attendances table
 * accepts (forenoon or afternoon), and keeps one row per student, date and session.
 */
class SingleAttendanceSessionTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $admin;

    private User $student;

    private StandardLink $class;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('usergroups')->upsert([
            ['id' => 3, 'name' => 'schooladmin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 6, 'name' => 'student', 'created_at' => now(), 'updated_at' => now()],
        ], 'id');
        $this->school = School::create([
            'name' => 'Session School', 'slug' => 'session-'.uniqid(), 'email' => 'ss-'.uniqid().'@t.sch.ug',
            'phone' => '070'.random_int(1000000, 9999999), 'status' => 1, 'registration_country' => 'Uganda',
        ]);
        $year = AcademicYear::create([
            'school_id' => $this->school->id, 'name' => (string) now()->year, 'description' => 'Current Academic Year',
            'start_date' => now()->subMonths(2), 'end_date' => now()->addMonths(6), 'status' => 1,
        ]);
        Cache::flush();

        $this->admin = User::factory()->create(['usergroup_id' => 3, 'school_id' => $this->school->id, 'email' => 'ss.admin@t.sch.ug']);
        $standard = Standard::create(['school_id' => $this->school->id, 'name' => 'primary', 'order' => 1, 'status' => 1]);
        $this->class = StandardLink::create([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'standard_id' => $standard->id,
            'section_id' => Section::create(['school_id' => $this->school->id, 'name' => 'SS P4', 'status' => 1])->id,
            'stream' => 'A', 'status' => 1,
        ]);
        $this->student = User::factory()->create(['usergroup_id' => 6, 'school_id' => $this->school->id, 'name' => 'Session Pupil', 'email' => 'ss.pupil@t.sch.ug']);
        StudentAcademic::create(['school_id' => $this->school->id, 'academic_year_id' => $year->id, 'user_id' => $this->student->id, 'standardLink_id' => $this->class->id]);

        $this->actingAs($this->admin);
    }

    private function rows(): \Illuminate\Support\Collection
    {
        return Attendance::where('user_id', $this->student->id)->orderBy('id')->get();
    }

    public function test_confirming_toshis_single_attendance_card_saves_a_forenoon_row(): void
    {
        $args = ['student' => 'Session Pupil', 'date' => '2026-11-16', 'status' => 'absent'];
        $reply = (new RecordAttendanceTool)->handle(new Request($args), WriteContext::confirmed('toolRecordAttendance', $args, $this->admin));

        $this->assertStringStartsWith('✅', $reply, $reply);
        $this->assertCount(1, $this->rows());
        $this->assertSame('forenoon', $this->rows()->first()->session);
        $this->assertSame(0, (int) $this->rows()->first()->status);
        $this->assertSame($this->class->id, (int) $this->rows()->first()->standardLink_id);
    }

    public function test_morning_and_afternoon_are_saved_as_the_tables_own_sessions(): void
    {
        $morning = ToshiActionService::recordAttendance($this->admin, ['student' => 'Session Pupil', 'date' => '2026-11-16', 'status' => 'present', 'session' => 'morning']);
        $afternoon = ToshiActionService::recordAttendance($this->admin, ['student' => 'Session Pupil', 'date' => '2026-11-16', 'status' => 'late', 'session' => 'Afternoon']);

        $this->assertTrue($morning['success'], $morning['message']);
        $this->assertTrue($afternoon['success'], $afternoon['message']);
        $this->assertSame(['forenoon', 'afternoon'], $this->rows()->pluck('session')->all());
    }

    public function test_an_unknown_session_is_refused_and_nothing_is_saved(): void
    {
        $result = ToshiActionService::recordAttendance($this->admin, ['student' => 'Session Pupil', 'date' => '2026-11-16', 'status' => 'present', 'session' => 'evening']);

        $this->assertFalse($result['success']);
        $this->assertSame('Session must be morning or afternoon.', $result['message']);
        $this->assertCount(0, $this->rows());
    }

    public function test_recording_the_same_day_twice_changes_the_one_row(): void
    {
        ToshiActionService::recordAttendance($this->admin, ['student' => 'Session Pupil', 'date' => '2026-11-16', 'status' => 'absent']);
        $again = ToshiActionService::recordAttendance($this->admin, ['student' => 'Session Pupil', 'date' => '2026-11-16', 'status' => 'present']);

        $this->assertTrue($again['success'], $again['message']);
        $this->assertCount(1, $this->rows());
        $this->assertSame(1, (int) $this->rows()->first()->status);
    }

    public function test_toshis_bulk_action_without_a_session_saves_forenoon_rows(): void
    {
        $result = ToshiActionService::recordBulkAttendance($this->admin, [
            'date' => '2026-11-16', 'students' => [['student' => 'Session Pupil', 'status' => 'present']],
        ]);

        $this->assertStringContainsString('1 marked, 0 failed', $result['message']);
        $this->assertSame(['forenoon'], $this->rows()->pluck('session')->all());
    }
}
