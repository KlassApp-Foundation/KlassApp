<?php

namespace Tests\Feature\Students;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\AcademicYear;
use App\Models\School;
use App\Models\Section;
use App\Models\Standard;
use App\Models\StandardLink;
use App\Models\StudentAcademic;
use App\Models\StudentParentLink;
use App\Models\User;
use App\Models\Userprofile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Student forms show "KLS" as a fixed prefix, so a person types the digits only. A typed or
 * pasted "KLS" at the start is removed before saving, and the number is stored as "KLS" plus
 * the digits on the user, the profile and the year's record.
 */
class KlsNumberTypedOnStudentFormTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $admin;

    private User $student;

    private User $parent;

    private StandardLink $stream;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->withoutMiddleware(VerifyCsrfToken::class);

        DB::table('usergroups')->upsert([
            ['id' => 3, 'name' => 'schooladmin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 5, 'name' => 'teacher', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 6, 'name' => 'student', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 7, 'name' => 'parent', 'created_at' => now(), 'updated_at' => now()],
        ], 'id');

        $this->school = School::create([
            'name' => 'Roster Form School',
            'slug' => 'roster-form-'.uniqid(),
            'email' => 'roster-form-'.uniqid().'@t.sch.ug',
            'phone' => '+256703'.random_int(100000, 999999),
            'status' => 1,
            'registration_country' => 'Uganda',
        ]);
        $year = AcademicYear::create([
            'school_id' => $this->school->id,
            'name' => '2026',
            'description' => 'AY',
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'status' => 1,
        ]);
        $standard = Standard::create([
            'school_id' => $this->school->id, 'name' => 'primary', 'order' => 1, 'status' => 1,
        ]);
        $section = Section::create([
            'school_id' => $this->school->id, 'name' => 'P.5 A', 'status' => 1,
        ]);
        $this->stream = StandardLink::create([
            'school_id' => $this->school->id,
            'academic_year_id' => $year->id,
            'standard_id' => $standard->id,
            'section_id' => $section->id,
            'stream' => 'A',
            'status' => 1,
        ]);
        Section::create(['school_id' => $this->school->id, 'name' => 'P.3', 'status' => 1]);
        StandardLink::create([
            'school_id' => $this->school->id,
            'academic_year_id' => $year->id,
            'standard_id' => $standard->id,
            'section_id' => Section::query()->where('name', 'P.3')->where('school_id', $this->school->id)->value('id'),
            'status' => 1,
        ]);

        $this->admin = $this->person(3, 'Form Admin', 'form.admin@roster.test');
        $this->student = $this->person(6, 'Amina Pupil', 'amina.pupil@roster.test', [
            'mobile_no' => '+256700111222',
        ]);
        $this->student->userprofile->forceFill([
            'address' => 'Plot 4, Kampala',
            'notes' => 'kept-note',
            'gender' => 'female',
            'date_of_birth' => '2015-04-02',
        ])->save();
        StudentAcademic::create([
            'school_id' => $this->school->id,
            'academic_year_id' => $year->id,
            'user_id' => $this->student->id,
            'standardLink_id' => $this->stream->id,
            'lin' => 'LIN-KEEP-1',
            'school_student_id' => 'SUN-KEEP',
        ]);
        $this->parent = $this->person(7, 'Grace Parent', 'grace.parent@roster.test', [
            'mobile_no' => '+256700333444',
        ]);
        $this->parent->userprofile->forceFill([
            'address' => 'Parent lane',
            'notes' => 'kept-parent-note',
        ])->save();
        StudentParentLink::create([
            'school_id' => $this->school->id,
            'parent_id' => $this->parent->id,
            'student_id' => $this->student->id,
            'status' => 1,
        ]);
    }

    private function save(array $extra): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->admin)->post('/admin/student/edit/'.$this->student->name, array_merge([
            'name' => $this->student->name, 'class' => 'P.5 A', 'stream' => 'A', 'gender' => 'female',
            'date_of_birth' => '2015-04-02', 'parent_name' => '', 'parent_phone' => '',
        ], $extra));
    }

    private function storedKls(): array
    {
        return [
            $this->student->fresh()->registration_number,
            $this->student->userprofile->fresh()->registration_number,
            StudentAcademic::query()->where('user_id', $this->student->id)->value('klassapp_student_id'),
        ];
    }

    public function test_digits_only_save_as_the_kls_number(): void
    {
        $this->save(['registration_number' => '0090001'])->assertSessionHasNoErrors();

        $this->assertSame(['KLS0090001', 'KLS0090001', 'KLS0090001'], $this->storedKls());
    }

    public function test_a_pasted_kls_prefix_saves_the_same_number(): void
    {
        $this->save(['registration_number' => ' kls 0090001 '])->assertSessionHasNoErrors();

        $this->assertSame(['KLS0090001', 'KLS0090001', 'KLS0090001'], $this->storedKls());
    }

    public function test_the_check_accepts_digits_with_or_without_kls_and_refuses_other_text(): void
    {
        foreach (['0090001', 'KLS0090001', 'kls0090001'] as $typed) {
            $this->actingAs($this->admin)
                ->postJson('/admin/student/edit/validationUser/'.$this->student->name, ['registration_number' => $typed])
                ->assertJsonMissingValidationErrors('registration_number');
        }

        $this->actingAs($this->admin)
            ->postJson('/admin/student/edit/validationUser/'.$this->student->name, ['registration_number' => 'KLS00A0001'])
            ->assertJsonValidationErrors(['registration_number' => 'Type the number only. KLS is added for you.']);
    }

    public function test_an_admin_changes_a_given_number_on_every_record(): void
    {
        $this->student->forceFill(['registration_number' => 'KLS0090007'])->save();

        $this->save(['registration_number' => '0090007'])->assertSessionHasNoErrors();
        $this->save(['registration_number' => '0090008'])->assertSessionHasNoErrors();

        $this->assertSame(['KLS0090008', 'KLS0090008', 'KLS0090008'], $this->storedKls());
    }

    public function test_a_teacher_fills_in_a_missing_number_but_cannot_change_a_given_one(): void
    {
        $form = app(\App\Services\People\SimpleRosterForm::class);
        $fields = ['name' => $this->student->name, 'class' => 'P.5 A', 'stream' => 'A'];

        $form->updateStudent($this->student->fresh(), $fields + ['registration_number' => '0090011']);
        $this->assertSame('KLS0090011', $this->student->fresh()->registration_number);

        try {
            $form->updateStudent($this->student->fresh(), $fields + ['registration_number' => '0090012']);
            $this->fail('A teacher changed a given KLS number.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertSame('This student already has a KLS number, and it cannot be changed here.', $e->errors()['registration_number'][0]);
        }
        $this->assertSame('KLS0090011', $this->student->fresh()->registration_number);
    }

    public function test_another_schools_number_is_refused(): void
    {
        $otherSchool = School::create([
            'name' => 'Other KLS School', 'slug' => 'other-kls-'.uniqid(), 'email' => 'other-kls-'.uniqid().'@t.sch.ug',
            'phone' => '+256704'.random_int(100000, 999999), 'status' => 1, 'registration_country' => 'Uganda',
        ]);
        $this->person(6, 'Elsewhere Pupil', 'elsewhere.pupil@roster.test', ['registration_number' => 'KLS0090021'], $otherSchool);

        $this->save(['registration_number' => '0090021'])->assertSessionHasErrors(['registration_number' => 'That KLS number belongs to another student.']);
        $this->assertNull($this->student->fresh()->registration_number);
    }

    /** Seeded learners carry the number on the user only, not on the year's record. */
    public function test_a_seeded_learners_number_shows_in_the_list_the_roster_and_the_edit_form(): void
    {
        $this->student->forceFill(['registration_number' => 'KLS0090031'])->save();
        $this->assertNull(StudentAcademic::query()->where('user_id', $this->student->id)->value('klassapp_student_id'));

        $this->actingAs($this->admin)->get('/admin/students')
            ->assertOk()
            ->assertSee('KLS0090031');
        $this->actingAs($this->admin)->get('/admin/students?search=0090031')
            ->assertOk()
            ->assertSee('Amina Pupil');

        \Livewire\Livewire::actingAs($this->admin)->test(\App\Livewire\ClassRoster\Show::class, [
            'sectionId' => $this->stream->section_id,
            'academicYearId' => $this->stream->academic_year_id,
        ])->assertSee('KLS0090031');

        $this->actingAs($this->admin)->get('/admin/student/edit/'.$this->student->name)
            ->assertOk()
            ->assertSeeInOrder(['KLS number', '>KLS</span>', 'name="registration_number" value="0090031"'], false)
            ->assertSee('Type the 7 or 11 digits only. KLS is added for you.');
    }

    public function test_a_wrong_length_or_another_students_number_is_refused(): void
    {
        $this->save(['registration_number' => '123'])->assertSessionHasErrors(['registration_number' => 'A KLS number has 7 or 11 digits.']);

        $this->person(6, 'Other Pupil', 'other.pupil@roster.test', ['registration_number' => 'KLS0090009']);
        $this->save(['registration_number' => 'KLS0090009'])->assertSessionHasErrors(['registration_number' => 'That KLS number belongs to another student.']);

        $this->assertNull($this->student->fresh()->registration_number);
    }

    public function test_a_form_without_the_field_leaves_the_number_alone(): void
    {
        $this->student->forceFill(['registration_number' => 'KLS0090007'])->save();

        $this->save([])->assertSessionHasNoErrors();

        $this->assertSame('KLS0090007', $this->student->fresh()->registration_number);
    }

    private function person(int $group, string $name, string $email, array $extra = [], ?School $school = null): User
    {
        $school = $school ?: $this->school;
        $user = User::create(array_merge([
            'school_id' => $school->id,
            'usergroup_id' => $group,
            'name' => $name,
            'email' => $email,
            'password' => bcrypt('secret'),
            'status' => 'active',
            'email_verified' => 1,
        ], $extra));
        Userprofile::create([
            'user_id' => $user->id,
            'school_id' => $school->id,
            'usergroup_id' => $group,
            'firstname' => explode(' ', $name)[0],
            'lastname' => explode(' ', $name, 2)[1] ?? '',
        ]);

        return $user->fresh('userprofile');
    }
}
