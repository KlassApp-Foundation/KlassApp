<?php

namespace Tests\Feature\Teacher;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\AcademicYear;
use App\Models\School;
use App\Models\Section;
use App\Models\Standard;
use App\Models\StandardLink;
use App\Models\Subject;
use App\Models\TeacherProfile;
use App\Models\Teacherlink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * A teacher's class pages (student list and class attendance) open for the teacher's own
 * classes; principals and vice principals see every class of their school.
 */
class TeacherClassPagesAccessTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private StandardLink $homeroom;

    private StandardLink $subjectClass;

    private StandardLink $headedClass;

    private StandardLink $otherClass;

    private User $teacher;

    private User $head;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->withoutMiddleware(VerifyCsrfToken::class);

        DB::table('usergroups')->upsert([
            ['id' => 5, 'name' => 'teacher', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 6, 'name' => 'student', 'created_at' => now(), 'updated_at' => now()],
        ], 'id');

        $this->school = School::create([
            'name' => 'Class Access School', 'slug' => 'class-access-'.uniqid(),
            'email' => 'ca-'.uniqid().'@t.sch.ug', 'phone' => '070'.random_int(1000000, 9999999),
            'status' => 1, 'registration_country' => 'Uganda',
        ]);
        $year = AcademicYear::create([
            'school_id' => $this->school->id, 'name' => (string) now()->year, 'description' => 'Current Academic Year',
            'start_date' => now()->subMonths(2)->startOfDay(), 'end_date' => now()->addMonths(6)->endOfDay(), 'status' => 1,
        ]);
        Cache::flush();

        $this->teacher = User::factory()->create(['usergroup_id' => 5, 'school_id' => $this->school->id, 'email' => 'ca.teacher@t.sch.ug']);
        $this->head = User::factory()->create(['usergroup_id' => 5, 'school_id' => $this->school->id, 'email' => 'ca.head@t.sch.ug']);
        $peer = User::factory()->create(['usergroup_id' => 5, 'school_id' => $this->school->id, 'email' => 'ca.peer@t.sch.ug']);
        TeacherProfile::create(['school_id' => $this->school->id, 'academic_year_id' => $year->id, 'user_id' => $this->head->id, 'designation' => 'principal']);

        $standard = Standard::create(['school_id' => $this->school->id, 'name' => 'primary', 'order' => 1, 'status' => 1]);
        $link = function (string $sectionName, User $classTeacher, ?User $sectionHead = null) use ($standard, $year) {
            $section = Section::create(['school_id' => $this->school->id, 'name' => $sectionName, 'status' => 1, 'class_teacher_id' => $sectionHead?->id]);

            return StandardLink::create([
                'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'standard_id' => $standard->id,
                'section_id' => $section->id, 'class_teacher_id' => $classTeacher->id, 'stream' => 'A', 'status' => 1,
            ]);
        };

        $this->homeroom = $link('CA P7', $this->teacher);
        $this->subjectClass = $link('CA P6', $peer);
        $this->headedClass = $link('CA P5', $peer, $this->teacher);
        $this->otherClass = $link('CA P4', $peer);

        $subject = Subject::create([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'standard_id' => $standard->id,
            'section_id' => $this->subjectClass->section_id, 'name' => 'Science', 'status' => 1,
        ]);
        Teacherlink::create([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id,
            'standardLink_id' => $this->subjectClass->id, 'subject_id' => $subject->id, 'teacher_id' => $this->teacher->id,
        ]);
    }

    /** @return array<string, array{0: string, 1: string}> */
    private function pages(int $id): array
    {
        return [
            'student list' => ['get', "/teacher/standardLink/show/students/{$id}"],
            'student attendance' => ['get', "/teacher/standardLink/show/student/attendances/{$id}"],
            'class attendance' => ['get', "/teacher/standardLink/show/attendances/{$id}"],
            'class attendance by month' => ['post', "/teacher/standardLink/show/attendances/{$id}"],
        ];
    }

    private function open(User $user, string $method, string $url)
    {
        return $this->actingAs($user)->{$method.'Json'}($url, ['select_month' => now()->format('m-Y')]);
    }

    public function test_a_teacher_opens_the_class_pages_of_their_own_classes(): void
    {
        foreach ([$this->homeroom, $this->subjectClass, $this->headedClass] as $class) {
            foreach ($this->pages($class->id) as $name => [$method, $url]) {
                $this->assertNotSame(403, $this->open($this->teacher, $method, $url)->status(), "{$name} of class {$class->id}");
            }
        }
    }

    public function test_a_teacher_cannot_open_the_class_pages_of_a_class_they_do_not_teach(): void
    {
        foreach ($this->pages($this->otherClass->id) as $name => [$method, $url]) {
            $this->open($this->teacher, $method, $url)->assertForbidden();
        }
    }

    public function test_a_principal_opens_the_class_pages_of_every_class_in_the_school(): void
    {
        foreach ($this->pages($this->otherClass->id) as $name => [$method, $url]) {
            $this->assertNotSame(403, $this->open($this->head, $method, $url)->status(), $name);
        }
    }

    public function test_an_unknown_class_is_refused(): void
    {
        foreach ($this->pages(999999) as $name => [$method, $url]) {
            $this->open($this->teacher, $method, $url)->assertForbidden();
        }
    }
}
