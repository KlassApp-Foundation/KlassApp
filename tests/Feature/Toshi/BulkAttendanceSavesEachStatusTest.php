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

/** Recording a class's attendance through Toshi saves each student's own status. */
class BulkAttendanceSavesEachStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_student_is_saved_with_the_status_given(): void
    {
        DB::table('usergroups')->upsert([
            ['id' => 3, 'name' => 'schooladmin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 6, 'name' => 'student', 'created_at' => now(), 'updated_at' => now()],
        ], 'id');
        $school = School::create([
            'name' => 'Bulk Attendance School', 'slug' => 'bulk-att-'.uniqid(), 'email' => 'ba-'.uniqid().'@t.sch.ug',
            'phone' => '070'.random_int(1000000, 9999999), 'status' => 1, 'registration_country' => 'Uganda',
        ]);
        $year = AcademicYear::create([
            'school_id' => $school->id, 'name' => (string) now()->year, 'description' => 'Current Academic Year',
            'start_date' => now()->subMonths(2), 'end_date' => now()->addMonths(6), 'status' => 1,
        ]);
        Cache::flush();

        $admin = User::factory()->create(['usergroup_id' => 3, 'school_id' => $school->id, 'email' => 'ba.admin@t.sch.ug']);
        $names = ['Present Pupil' => 'present', 'Absent Pupil' => 'absent', 'Late Pupil' => 'late'];
        $standard = Standard::create(['school_id' => $school->id, 'name' => 'primary', 'order' => 1, 'status' => 1]);
        $section = Section::create(['school_id' => $school->id, 'name' => 'BA P4', 'status' => 1]);
        $class = StandardLink::create([
            'school_id' => $school->id, 'academic_year_id' => $year->id, 'standard_id' => $standard->id,
            'section_id' => $section->id, 'stream' => 'A', 'status' => 1,
        ]);
        foreach (array_keys($names) as $i => $name) {
            $student = User::factory()->create(['usergroup_id' => 6, 'school_id' => $school->id, 'name' => $name, 'email' => "ba.s{$i}@t.sch.ug"]);
            StudentAcademic::create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'user_id' => $student->id, 'standardLink_id' => $class->id]);
        }

        $date = now()->toDateString();
        $students = [];
        foreach ($names as $name => $status) {
            $students[] = ['student' => $name, 'date' => $date, 'status' => $status];
        }

        $this->actingAs($admin);
        $reply = (new RecordBulkAttendanceTool)->handle(
            new Request(['students' => $students]),
            WriteContext::confirmed('toolRecordBulkAttendance', [], $admin),
        );

        $this->assertStringContainsString('Attendance recorded for 3 student(s)', $reply);
        $saved = [];
        foreach ($names as $name => $status) {
            $row = Attendance::where('school_id', $school->id)
                ->where('user_id', User::where('name', $name)->where('school_id', $school->id)->value('id'))
                ->whereDate('date', $date)->first();
            $this->assertNotNull($row, $name);
            $saved[$name] = ['status' => (int) $row->status, 'remarks' => $row->remarks];
        }
        $this->assertSame(
            ['Present Pupil' => 1, 'Absent Pupil' => 0, 'Late Pupil' => 1],
            array_map(fn ($r) => $r['status'], $saved),
            'the absent student is saved as absent',
        );
        $this->assertSame($names, array_map(fn ($r) => $r['remarks'], $saved), 'the word given is kept');
    }
}
