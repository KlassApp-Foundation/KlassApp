<?php

namespace Tests\Feature\Cache;

use App\Helpers\SiteHelper;
use App\Models\AcademicYear;
use App\Models\School;
use App\Models\StudentAcademic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Cached values that hold one school's data are keyed by that school, so a
 * value cached for one school is never served to another.
 */
class SchoolScopedCacheKeysTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    private int $phone = 700000100;

    private function school(string $slug): School
    {
        return School::create([
            'name' => 'School '.$slug,
            'email' => $slug.'@cache-scope.test',
            'phone' => '0'.($this->phone++),
            'slug' => $slug,
            'status' => 1,
        ]);
    }

    private function currentYear(School $school, string $name = '2026'): AcademicYear
    {
        return AcademicYear::create([
            'school_id' => $school->id,
            'name' => $name,
            'description' => 'Year '.$name,
            'start_date' => $name.'-01-01',
            'end_date' => $name.'-12-31',
            'status' => 1,
        ]);
    }

    private function user(School $school, int $usergroupId, string $name): User
    {
        return User::create([
            'school_id' => $school->id,
            'usergroup_id' => $usergroupId,
            'name' => $name,
            'email' => strtolower(str_replace(' ', '.', $name)).'-'.uniqid().'@cache-scope.test',
            'password' => Hash::make('unused'),
            'status' => 'active',
            'email_verified' => 1,
        ]);
    }

    public function test_an_academic_year_view_override_in_one_school_does_not_change_another_schools_year(): void
    {
        $schoolA = $this->school('cache-scope-a');
        $schoolB = $this->school('cache-scope-b');
        $this->currentYear($schoolA, '2026');
        $pastA = AcademicYear::create([
            'school_id' => $schoolA->id, 'name' => '2025', 'description' => 'Year 2025',
            'start_date' => '2025-01-01', 'end_date' => '2025-12-31', 'status' => 0,
        ]);
        $yearB = $this->currentYear($schoolB, '2026');

        // School A's admin views a past year.
        $adminA = $this->user($schoolA, 3, 'Admin A');
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $this->actingAs($adminA)->post('/admin/academicyear/index', ['academic_year_id' => $pastA->id])->assertOk();
        $this->actingAs($adminA)->getJson('/admin/list/academicyear')->assertJsonPath('current_year.id', $pastA->id);

        // School B still resolves its own current year.
        $resolvedB = SiteHelper::getAcademicYear($schoolB->id);
        $this->assertNotNull($resolvedB, 'school B lost its academic year');
        $this->assertSame($yearB->id, $resolvedB->id);
    }

    public function test_a_cached_class_list_is_not_served_to_another_school(): void
    {
        $schoolA = $this->school('cache-scope-c');
        $schoolB = $this->school('cache-scope-d');
        $yearA = $this->currentYear($schoolA);
        $yearB = $this->currentYear($schoolB);
        $classId = 4242;

        $student = $this->user($schoolA, 6, 'Student A');
        StudentAcademic::create([
            'school_id' => $schoolA->id, 'academic_year_id' => $yearA->id,
            'user_id' => $student->id, 'standardLink_id' => $classId,
        ]);

        $this->assertCount(1, SiteHelper::getClassStudents($schoolA->id, $yearA->id, $classId));
        $this->assertSame(1, SiteHelper::getClassStudentCount($schoolA->id, $yearA->id, $classId));

        $this->assertCount(0, SiteHelper::getClassStudents($schoolB->id, $yearB->id, $classId));
        $this->assertSame(0, SiteHelper::getClassStudentCount($schoolB->id, $yearB->id, $classId));
    }

    public function test_saving_a_student_clears_their_cached_class_list(): void
    {
        $school = $this->school('cache-scope-e');
        $year = $this->currentYear($school);
        $classId = 4343;

        $student = $this->user($school, 6, 'Student E');
        StudentAcademic::create([
            'school_id' => $school->id, 'academic_year_id' => $year->id,
            'user_id' => $student->id, 'standardLink_id' => $classId,
        ]);
        $this->assertSame(1, SiteHelper::getClassStudentCount($school->id, $year->id, $classId));

        // A fresh instance, as in a real request (the created() hook cached a null relation).
        $student->fresh()->forceFill(['status' => 'inactive'])->save();

        $this->assertSame(0, SiteHelper::getClassStudentCount($school->id, $year->id, $classId));
        $this->assertCount(0, SiteHelper::getClassStudents($school->id, $year->id, $classId));
    }
}
