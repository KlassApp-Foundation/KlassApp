<?php

namespace Tests\Feature\Onboarding\OnboardingEngine;

use App\Models\AcademicYear;
use App\Models\School;
use App\Models\Section;
use App\Models\Standard;
use App\Models\StandardLink;
use App\Models\StudentAcademic;
use App\Models\User;
use App\Models\Userprofile;
use App\Services\OnboardingEngine;
use App\Services\StudentIdGeneratorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SaveStudentsTest extends TestCase
{
    use RefreshDatabase;

    private School $school;
    private AcademicYear $year;
    private StandardLink $link;
    private Section $section;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::create([
            'name' => 'Test School '.Str::random(6),
            'email' => Str::random(8).'@test.sch.ug',
            'phone' => '+256700'.random_int(100000, 999999),
            'slug' => Str::random(10),
            'status' => 1,
            'toshi_enabled' => 0,
        ]);

        $this->year = AcademicYear::create([
            'school_id' => $this->school->id,
            'name' => '2026',
            'description' => 'Current Academic Year',
            'start_date' => now()->startOfYear(),
            'end_date' => now()->endOfYear(),
            'status' => 1,
        ]);

        $standard = Standard::create([
            'school_id' => $this->school->id,
            'name' => 'primary_lower',
            'order' => 1,
            'status' => 1,
        ]);

        $this->section = Section::create([
            'school_id' => $this->school->id,
            'name' => 'P.1',
            'status' => 1,
        ]);

        $this->link = StandardLink::create([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->year->id,
            'standard_id' => $standard->id,
            'section_id' => $this->section->id,
            'status' => 1,
        ]);

        // Seed usergroups so User::create works
        \DB::table('usergroups')->insertOrIgnore([
            ['id' => 3, 'name' => 'schooladmin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 5, 'name' => 'teacher', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 6, 'name' => 'student', 'created_at' => now(), 'updated_at' => now()],
        ]);

        // Seed a student_id_sequences row so StudentIdGeneratorService works
        \DB::table('student_id_sequences')->insertOrIgnore([
            'school_id' => $this->school->id,
            'next_seq' => 1,
        ]);
    }

    public function test_creates_student_without_a_password(): void
    {
        $engine = app(OnboardingEngine::class);

        $engine->saveStudents($this->school, $this->year, [
            ['name' => 'Alice Student'],
        ]);

        $student = User::where('usergroup_id', 6)->where('school_id', $this->school->id)->first();
        $this->assertNotNull($student);
        $this->assertEquals(6, $student->usergroup_id);
        $this->assertEquals($this->school->id, $student->school_id);
        // No credential exists until the student opens a setup link.
        $this->assertNull($student->password);
        $this->assertSame(1, (int) $student->is_reset);
    }

    public function test_sets_is_reset_on_created_student(): void
    {
        $engine = app(OnboardingEngine::class);

        $engine->saveStudents($this->school, $this->year, [
            ['name' => 'Reset Student'],
        ]);

        $student = User::where('usergroup_id', 6)->where('school_id', $this->school->id)->first();
        $this->assertEquals(1, $student->is_reset);
    }

    public function test_creates_userprofile_for_student(): void
    {
        $engine = app(OnboardingEngine::class);

        $engine->saveStudents($this->school, $this->year, [
            ['name' => 'Profile Student'],
        ]);

        $student = User::where('usergroup_id', 6)->where('school_id', $this->school->id)->first();
        $this->assertNotNull($student);

        $profile = Userprofile::where('user_id', $student->id)->first();
        $this->assertNotNull($profile);
        $this->assertEquals(6, $profile->usergroup_id);
    }

    public function test_generates_klassapp_id_for_student(): void
    {
        $engine = app(OnboardingEngine::class);

        $result = $engine->saveStudents($this->school, $this->year, [
            ['name' => 'Klass Student'],
        ]);

        $this->assertNotEmpty($result['created'][0]['klassapp_id']);

        $student = User::where('usergroup_id', 6)->where('school_id', $this->school->id)->first();
        $this->assertNotNull($student->registration_number);
    }

    public function test_creates_student_academic_with_class_assignment(): void
    {
        $engine = app(OnboardingEngine::class);

        $result = $engine->saveStudents($this->school, $this->year, [
            ['name' => 'Assigned Student', 'class' => 'P.1'],
        ]);

        $student = User::where('usergroup_id', 6)->where('school_id', $this->school->id)->first();
        $this->assertNotNull($student);

        $academic = StudentAcademic::where('user_id', $student->id)->first();
        $this->assertNotNull($academic);
        $this->assertEquals($this->link->id, $academic->standardLink_id);
        $this->assertEquals($this->school->id, $academic->school_id);
        $this->assertEquals($this->year->id, $academic->academic_year_id);
    }

    public function test_student_without_class_is_created_unenrolled(): void
    {
        // The admin did not choose a class, so the engine must NOT silently
        // enrol the student in the school's first StandardLink (the removed
        // $firstLink fallback). The student still exists with a KlassApp ID.
        $engine = app(OnboardingEngine::class);

        $result = $engine->saveStudents($this->school, $this->year, [
            ['name' => 'No Class Student'],
        ]);

        $student = User::where('usergroup_id', 6)->where('school_id', $this->school->id)->first();
        $this->assertNotNull($student);

        $academic = StudentAcademic::where('user_id', $student->id)->first();
        $this->assertNotNull($academic);
        $this->assertNull($academic->standardLink_id);
        $this->assertNotNull(\App\Services\Students\LearnerNumbers::kls(\App\Models\User::find($academic->user_id)));
        $this->assertNull($result['created'][0]['class']);
    }

    public function test_paste_shape_name_only_drafts_are_all_unenrolled(): void
    {
        // Wizard paste / Toshi commit funnel name-only records into the engine.
        // None of them may land in the first StandardLink.
        $engine = app(OnboardingEngine::class);

        $engine->saveStudents($this->school, $this->year, [
            ['name' => 'Amara Nansubuga'],
            ['name' => 'Kiiza Ssemakula'],
            ['name' => 'Sarah Achieng'],
        ]);

        $this->assertSame(3, StudentAcademic::where('school_id', $this->school->id)->count());
        $this->assertSame(
            0,
            StudentAcademic::where('school_id', $this->school->id)->whereNotNull('standardLink_id')->count()
        );
    }

    public function test_marks_email_verified(): void
    {
        $engine = app(OnboardingEngine::class);

        $engine->saveStudents($this->school, $this->year, [
            ['name' => 'Verified Student'],
        ]);

        $student = User::where('usergroup_id', 6)->where('school_id', $this->school->id)->first();
        $this->assertEquals(1, $student->email_verified);
    }

    public function test_skips_empty_name(): void
    {
        $engine = app(OnboardingEngine::class);

        $result = $engine->saveStudents($this->school, $this->year, [
            ['name' => ''],
        ]);

        $this->assertCount(0, $result['created']);
        $this->assertCount(1, $result['skipped']);
    }

    public function test_returns_created_and_skipped_arrays(): void
    {
        $engine = app(OnboardingEngine::class);

        $result = $engine->saveStudents($this->school, $this->year, [
            ['name' => 'Good Student'],
            ['name' => ''],
        ]);

        $this->assertCount(1, $result['created']);
        $this->assertEquals('Good Student', $result['created'][0]['name']);
        $this->assertCount(1, $result['skipped']);
    }

    public function test_handles_empty_student_list(): void
    {
        $engine = app(OnboardingEngine::class);

        $result = $engine->saveStudents($this->school, $this->year, []);

        $this->assertCount(0, $result['created']);
        $this->assertCount(0, $result['skipped']);
    }

    public function test_provided_email_collision_throws_validation_exception(): void
    {
        User::create([
            'school_id' => $this->school->id,
            'usergroup_id' => 6,
            'name' => 'Existing Student',
            'email' => 'student.dup@test.sch.ug',
            'password' => bcrypt('whatever'),
            'status' => 'active',
            'email_verified' => 1,
        ]);

        $engine = app(OnboardingEngine::class);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->expectExceptionMessageMatches('/student\.dup@test\.sch\.ug/');

        $engine->saveStudents($this->school, $this->year, [
            ['name' => 'New Student', 'email' => 'student.dup@test.sch.ug', 'class' => 'P.1'],
        ]);
    }

    public function test_lin_collision_throws_validation_exception(): void
    {
        $existing = User::create([
            'school_id' => $this->school->id,
            'usergroup_id' => 6,
            'name' => 'Existing Student',
            'email' => 'lin.holder@test.sch.ug',
            'password' => bcrypt('whatever'),
            'status' => 'active',
            'email_verified' => 1,
        ]);

        StudentAcademic::create([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->year->id,
            'user_id' => $existing->id,
            'standardLink_id' => $this->link->id,
        ]);
        \App\Models\User::whereKey($existing->id)->update(['registration_number' => 'KLS9990001']);
        \App\Services\Students\LearnerNumbers::store(\App\Models\User::find($existing->id), ['lin' => 'LIN2501001999']);

        $engine = app(OnboardingEngine::class);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->expectExceptionMessageMatches('/LIN2501001999/');

        $engine->saveStudents($this->school, $this->year, [
            ['name' => 'New Student', 'class' => 'P.1', 'lin' => 'LIN2501001999'],
        ]);
    }

    public function test_successful_save_with_unique_email_and_lin(): void
    {
        $engine = app(OnboardingEngine::class);

        $result = $engine->saveStudents($this->school, $this->year, [
            [
                'name' => 'Clean Student',
                'email' => 'clean.student.'.Str::random(6).'@test.sch.ug',
                'class' => 'P.1',
                'lin' => 'LIN'.random_int(1000000000, 1999999999),
            ],
        ]);

        $this->assertCount(1, $result['created']);
        $academic = StudentAcademic::where('user_id', $result['created'][0]['user_id'])->first();
        $this->assertNotNull($academic);
        $this->assertNotNull(\App\Services\Students\LearnerNumbers::lin(\App\Models\User::find($academic->user_id)));
    }

    public function test_blank_email_auto_generates_globally_unique_placeholder(): void
    {
        $engine = app(OnboardingEngine::class);

        $result = $engine->saveStudents($this->school, $this->year, [
            ['name' => 'No Email Student', 'class' => 'P.1'],
        ]);

        $this->assertCount(1, $result['created']);
        $this->assertStringContainsString('@', $result['created'][0]['email']);
        $this->assertTrue(User::where('email', $result['created'][0]['email'])->exists());
    }
}
