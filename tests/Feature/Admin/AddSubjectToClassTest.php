<?php

namespace Tests\Feature\Admin;

use App\Http\Middleware\MustBePrivilege;
use App\Http\Middleware\VerifyCsrfToken;
use App\Models\School;
use App\Models\Section;
use App\Models\StandardLink;
use App\Models\Subject;
use App\Models\Userprofile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\SyntheticClass;
use Tests\TestCase;

/**
 * Add subject needs only the class, name, code and type: the class's grade band comes from its
 * stream on the server, not from a hidden field filled by the page's script. A name is unique within
 * one class (the database key), not across a grade band.
 */
class AddSubjectToClassTest extends TestCase
{
    use RefreshDatabase;

    private SyntheticClass $class;

    private Section $sibling;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([VerifyCsrfToken::class, MustBePrivilege::class]);
        DB::table('usergroups')->insertOrIgnore([['id' => 3, 'name' => 'SchoolAdmin', 'created_at' => now(), 'updated_at' => now()]]);
        $this->class = SyntheticClass::build(['learners' => 1]);
        Userprofile::create(['user_id' => $this->class->admin->id, 'school_id' => $this->class->school->id, 'usergroup_id' => 3, 'status' => 'active']);
        // Another class in the same grade band, with its own stream.
        $this->sibling = Section::create(['school_id' => $this->class->school->id, 'name' => 'Primary Six', 'status' => 1]);
        StandardLink::create([
            'school_id' => $this->class->school->id, 'academic_year_id' => $this->class->year->id, 'standard_id' => $this->class->standard->id,
            'section_id' => $this->sibling->id, 'stream' => 'A', 'status' => 1,
        ]);
    }

    private function add(array $fields)
    {
        return $this->actingAs($this->class->admin)->post('/admin/subject/store', $fields + ['code' => 'RE', 'type' => 'core']);
    }

    public function test_a_subject_is_added_with_only_the_class_and_gets_the_classs_band(): void
    {
        $this->add(['section_id' => $this->sibling->id, 'name' => 'Religious Education'])
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.subjects'));

        $this->assertDatabaseHas('subjects', [
            'school_id' => $this->class->school->id, 'section_id' => $this->sibling->id, 'name' => 'Religious Education',
            'standard_id' => $this->class->standard->id, 'academic_year_id' => $this->class->year->id, 'type' => 'core',
        ]);
    }

    public function test_a_name_is_unique_within_a_class_not_across_the_band(): void
    {
        // English exists on Primary Five (SyntheticClass); Primary Six shares the band and may have it too.
        $this->add(['section_id' => $this->sibling->id, 'name' => 'English'])->assertSessionHasNoErrors();
        $this->add(['section_id' => $this->sibling->id, 'name' => 'English'])
            ->assertSessionHasErrors(['name' => 'This class already has a subject with that name.']);
        $this->assertSame(1, Subject::query()->where('section_id', $this->sibling->id)->where('name', 'English')->count());
    }

    public function test_a_class_with_no_stream_says_what_to_do(): void
    {
        $bare = Section::create(['school_id' => $this->class->school->id, 'name' => 'Primary Seven', 'status' => 1]);

        $this->add(['section_id' => $bare->id, 'name' => 'Religious Education'])
            ->assertSessionHasErrors(['standard_id' => 'This class has no stream yet. Add a stream to the class in Classes first.']);
    }

    public function test_another_schools_class_is_refused(): void
    {
        $other = School::create(['name' => 'Other', 'slug' => 'other-'.uniqid(), 'email' => uniqid().'@o.test', 'phone' => '0703'.random_int(100000, 999999), 'status' => 1]);
        $foreign = Section::create(['school_id' => $other->id, 'name' => 'P.4', 'status' => 1]);

        $this->add(['section_id' => $foreign->id, 'name' => 'Religious Education'])->assertSessionHasErrors('section_id');
        $this->assertSame(0, Subject::query()->where('section_id', $foreign->id)->count());
    }

    public function test_editing_a_subject_keeps_its_type_choices(): void
    {
        $subject = reset($this->class->subjects);

        $this->actingAs($this->class->admin)->patch(route('admin.subject.update', $subject->id), [
            'section_id' => $this->class->section->id, 'name' => 'English Language', 'code' => 'ENG', 'type' => 'elective',
        ])->assertSessionHasNoErrors();

        $this->assertSame(['ENGLISH LANGUAGE', 'elective'], [strtoupper((string) $subject->fresh()->name), $subject->fresh()->type]);
    }

    public function test_the_form_has_no_hidden_band_field_and_no_missing_icon(): void
    {
        $this->actingAs($this->class->admin)->get('/admin/subjects/add-new')->assertOk()
            ->assertDontSee('name="standard_id"', false)
            ->assertDontSee('uploads/icons/back.svg', false);
    }
}
