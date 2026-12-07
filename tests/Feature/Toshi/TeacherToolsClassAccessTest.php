<?php

namespace Tests\Feature\Toshi;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\School;
use App\Models\Section;
use App\Models\Standard;
use App\Models\StandardLink;
use App\Models\StudentAcademic;
use App\Models\Subject;
use App\Models\TeacherProfile;
use App\Models\Teacherlink;
use App\Models\User;
use App\Services\Toshi\TeacherActionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Toshi's teacher tools list students and record attendance only for the teacher's own classes;
 * principals and vice principals cover every class of their school.
 */
class TeacherToolsClassAccessTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private StandardLink $homeroom;

    private StandardLink $subjectClass;

    private StandardLink $headedClass;

    private StandardLink $otherClass;

    private User $teacher;

    private User $head;

    private User $ownStudent;

    private User $otherStudent;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        DB::table('usergroups')->upsert([
            ['id' => 5, 'name' => 'teacher', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 6, 'name' => 'student', 'created_at' => now(), 'updated_at' => now()],
        ], 'id');

        $this->school = School::create([
            'name' => 'Teacher Tools School', 'slug' => 'teacher-tools-'.uniqid(),
            'email' => 'tt-'.uniqid().'@t.sch.ug', 'phone' => '070'.random_int(1000000, 9999999),
            'status' => 1, 'registration_country' => 'Uganda',
        ]);
        $year = AcademicYear::create([
            'school_id' => $this->school->id, 'name' => (string) now()->year, 'description' => 'Current Academic Year',
            'start_date' => now()->subMonths(2)->startOfDay(), 'end_date' => now()->addMonths(6)->endOfDay(), 'status' => 1,
        ]);
        Cache::flush();

        $this->teacher = User::factory()->create(['usergroup_id' => 5, 'school_id' => $this->school->id, 'email' => 'tt.teacher@t.sch.ug']);
        $this->head = User::factory()->create(['usergroup_id' => 5, 'school_id' => $this->school->id, 'email' => 'tt.head@t.sch.ug']);
        $peer = User::factory()->create(['usergroup_id' => 5, 'school_id' => $this->school->id, 'email' => 'tt.peer@t.sch.ug']);
        TeacherProfile::create(['school_id' => $this->school->id, 'academic_year_id' => $year->id, 'user_id' => $this->head->id, 'designation' => 'principal']);

        $standard = Standard::create(['school_id' => $this->school->id, 'name' => 'primary', 'order' => 1, 'status' => 1]);
        $link = function (string $sectionName, User $classTeacher, ?User $sectionHead = null) use ($standard, $year) {
            $section = Section::create(['school_id' => $this->school->id, 'name' => $sectionName, 'status' => 1, 'class_teacher_id' => $sectionHead?->id]);

            return StandardLink::create([
                'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'standard_id' => $standard->id,
                'section_id' => $section->id, 'class_teacher_id' => $classTeacher->id, 'stream' => 'A', 'status' => 1,
            ]);
        };

        $this->homeroom = $link('TT P7', $this->teacher);
        $this->subjectClass = $link('TT P6', $peer);
        $this->headedClass = $link('TT P5', $peer, $this->teacher);
        $this->otherClass = $link('TT P4', $peer);

        $subject = Subject::create([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'standard_id' => $standard->id,
            'section_id' => $this->subjectClass->section_id, 'name' => 'Science', 'status' => 1,
        ]);
        $student = function (string $name, StandardLink $class) use ($year) {
            $user = User::factory()->create(['usergroup_id' => 6, 'school_id' => $this->school->id, 'name' => $name]);
            StudentAcademic::create(['school_id' => $this->school->id, 'academic_year_id' => $year->id, 'user_id' => $user->id, 'standardLink_id' => $class->id]);

            return $user;
        };
        $this->ownStudent = $student('Own Classpupil', $this->homeroom);
        $this->otherStudent = $student('Other Classpupil', $this->otherClass);

        Teacherlink::create([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id,
            'standardLink_id' => $this->subjectClass->id, 'subject_id' => $subject->id, 'teacher_id' => $this->teacher->id,
        ]);
    }

    private function mark(User $by, User $student, array $extra = []): array
    {
        return TeacherActionService::markAttendance($by, array_merge([
            'student' => (string) $student->id,
            'date' => now()->toDateString(),
            'status' => 'absent',
        ], $extra));
    }

    public function test_a_teacher_records_attendance_for_a_student_in_their_class(): void
    {
        $this->assertTrue($this->mark($this->teacher, $this->ownStudent)['success']);
        $this->assertDatabaseHas('attendances', ['user_id' => $this->ownStudent->id, 'status' => 0, 'standardLink_id' => $this->homeroom->id]);
    }

    public function test_a_teacher_cannot_record_attendance_for_a_student_outside_their_classes(): void
    {
        $this->assertFalse($this->mark($this->teacher, $this->otherStudent)['success']);
        $this->assertSame(0, Attendance::where('user_id', $this->otherStudent->id)->count());
    }

    public function test_a_teacher_cannot_record_attendance_against_a_class_they_do_not_teach(): void
    {
        $this->assertFalse($this->mark($this->teacher, $this->ownStudent, ['standardLink_id' => $this->otherClass->id])['success']);
        $this->assertSame(0, Attendance::where('user_id', $this->ownStudent->id)->count());
    }

    public function test_a_principal_records_attendance_for_any_class_in_the_school(): void
    {
        $this->assertTrue($this->mark($this->head, $this->otherStudent)['success']);
    }

    public function test_a_teacher_student_list_shows_only_their_classes(): void
    {
        $message = TeacherActionService::viewStudents($this->teacher)['message'];
        $this->assertStringContainsString('Own Classpupil', $message);
        $this->assertStringNotContainsString('Other Classpupil', $message);

        $all = TeacherActionService::viewStudents($this->head)['message'];
        $this->assertStringContainsString('Own Classpupil', $all);
        $this->assertStringContainsString('Other Classpupil', $all);
    }
}
