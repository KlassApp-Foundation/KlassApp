<?php

namespace Tests\Feature;

use App\Mail\TeacherInviteLinkMail;
use App\Models\AcademicYear;
use App\Models\School;
use App\Models\Section;
use App\Models\Standard;
use App\Models\StandardLink;
use App\Models\TeacherInvite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ClassTeacherInviteControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        DB::table('usergroups')->upsert([
            ['id' => 1, 'name' => 'superadmin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'name' => 'schooladmin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 5, 'name' => 'teacher', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 6, 'name' => 'student', 'created_at' => now(), 'updated_at' => now()],
        ], 'id');
    }

    public function test_admin_can_view_invite_form_for_their_section(): void
    {
        $admin = $this->admin();
        $section = Section::create([
            'school_id' => $admin->school_id,
            'name'      => 'P1 A',
            'status'    => 1,
        ]);
        StandardLink::create([
            'school_id'        => $admin->school_id,
            'section_id'       => $section->id,
            'standard_id'      => Standard::create(['school_id' => $admin->school_id, 'name' => 'primary', 'order' => 1, 'status' => 1])->id,
            'academic_year_id' => AcademicYear::create(['school_id' => $admin->school_id, 'name' => '2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 1])->id,
            'status'           => 1,
            'stream'           => 'A',
        ]);

        $response = $this->actingAs($admin)->get(
            route('admin.class-teacher-invite.create', $section)
        );

        $response->assertOk();
        $response->assertSee($section->name);
        $response->assertSee('Invite Class Teacher');
    }

    public function test_admin_can_invite_new_teacher_via_web_route(): void
    {
        $admin = $this->admin();
        $link = $this->stream($admin->school_id);

        $response = $this->actingAs($admin)->post(
            route('admin.class-teacher-invite.store', $link),
            ['email' => 'new@school.ug', 'name' => 'John Kato', 'phone' => '0777', 'confirmed' => '1']
        );

        $response->assertRedirect(route('admin.classes.index'));
        $response->assertSessionHas('successmessage');

        // New flow: a pending TeacherInvite is created, NOT a User
        $link->refresh();
        $this->assertNull($link->class_teacher_id, 'class_teacher_id should remain null');

        $invite = TeacherInvite::where('email', 'new@school.ug')->first();
        $this->assertNotNull($invite);
        $this->assertNull($invite->claimed_at);

        // Link-based mail queued
        Mail::assertQueued(TeacherInviteLinkMail::class);
    }

    public function test_pending_invites_list_omits_a_revoked_invite(): void
    {
        $admin = $this->admin();
        $link = $this->stream($admin->school_id);
        $section = Section::query()->findOrFail($link->section_id);

        TeacherInvite::create([
            'school_id' => $admin->school_id,
            'email' => 'revoked-invite@phase-one.test',
            'token_hash' => hash('sha256', str_repeat('e', 64)),
            'role' => 'class_teacher',
            'standard_link_id' => $link->id,
            'name' => 'Revoked Invite',
            'expires_at' => now()->addDay(),
            'revoked_at' => now(),
        ]);
        TeacherInvite::create([
            'school_id' => $admin->school_id,
            'email' => 'pending-invite@phase-one.test',
            'token_hash' => hash('sha256', str_repeat('f', 64)),
            'role' => 'class_teacher',
            'standard_link_id' => $link->id,
            'name' => 'Pending Invite',
            'expires_at' => now()->addDay(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.class-teacher-invite.create', $section))
            ->assertOk()
            ->assertSee('pending-invite@phase-one.test')
            ->assertDontSee('revoked-invite@phase-one.test');
    }

    public function test_missing_stream_message_is_visible_on_the_classes_page(): void
    {
        $admin = $this->admin();
        AcademicYear::create([
            'school_id' => $admin->school_id,
            'name' => '2026',
            'description' => 'Current Academic Year',
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'status' => 1,
        ]);
        Standard::create([
            'school_id' => $admin->school_id,
            'name' => 'primary',
            'order' => 1,
            'status' => 1,
        ]);
        $section = Section::create([
            'school_id' => $admin->school_id,
            'name' => 'P.4',
            'status' => 1,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.class-teacher-invite.create', $section))
            ->assertRedirect(route('admin.classes.index'))
            ->assertSessionHas('errormessage', 'No active stream found for this class.');

        $this->actingAs($admin)
            ->get(route('admin.classes.index'))
            ->assertOk()
            ->assertSee('No active stream found for this class.');
    }

    public function test_admin_can_reassign_existing_teacher_via_web_route(): void
    {
        $admin = $this->admin();
        $teacher = User::factory()->create([
            'school_id'    => $admin->school_id,
            'usergroup_id' => 5,
            'email'        => 'teacher@school.ug',
            'status'       => 'active',
        ]);
        $link = $this->stream($admin->school_id);

        $response = $this->actingAs($admin)->post(
            route('admin.class-teacher-invite.store', $link),
            ['email' => 'teacher@school.ug', 'existing_teacher_id' => $teacher->id, 'confirmed' => '1']
        );

        $response->assertRedirect(route('admin.classes.index'));
        $response->assertSessionHas('successmessage');

        $link->refresh();
        $this->assertSame($teacher->id, $link->class_teacher_id);
    }

    public function test_an_existing_teacher_picked_from_the_list_needs_no_email_or_name(): void
    {
        $admin = $this->admin();
        $teacher = User::factory()->create([
            'school_id'    => $admin->school_id,
            'usergroup_id' => 5,
            'email'        => 'picked@school.ug',
            'status'       => 'active',
        ]);
        $link = $this->stream($admin->school_id);

        $this->actingAs($admin)->post(
            route('admin.class-teacher-invite.store', $link),
            ['email' => '', 'name' => '', 'existing_teacher_id' => $teacher->id, 'confirmed' => '1']
        )->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.classes.index'))
            ->assertSessionHas('successmessage');

        $this->assertSame($teacher->id, $link->fresh()->class_teacher_id);

        // The form does not ask for an email up front: it is required only for a new teacher.
        $html = $this->actingAs($admin)->get(route('admin.class-teacher-invite.create', $link->section_id))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/class="mb-4 js-new-teacher-fields">\s*<label[^>]*>Email<\/label>/', $html);
        $this->assertDoesNotMatchRegularExpression('/<input type="email" name="email"[^>]*required/', $html);
    }

    public function test_a_new_teacher_still_needs_an_email(): void
    {
        $admin = $this->admin();
        $link = $this->stream($admin->school_id);

        $this->actingAs($admin)->post(
            route('admin.class-teacher-invite.store', $link),
            ['email' => '', 'name' => 'New Teacher', 'confirmed' => '1']
        )->assertSessionHasErrors('email');
    }

    private function admin(): User
    {
        $school = School::create([
            'name'   => 'Test School ' . uniqid(),
            'slug'   => 'test-' . uniqid(),
            'email'  => 'test-' . uniqid() . '@school.ug',
            'phone'  => '070' . random_int(1000000, 9999999),
            'status' => 1,
        ]);
        return User::factory()->create([
            'school_id'    => $school->id,
            'usergroup_id' => 3,
        ]);
    }

    private function stream(int $schoolId): StandardLink
    {
        $section = Section::create([
            'school_id' => $schoolId,
            'name'      => 'P1 A',
            'status'    => 1,
        ]);
        $standard = Standard::create([
            'school_id' => $schoolId,
            'name'      => 'primary',
            'order'     => 1,
            'status'    => 1,
        ]);
        $year = AcademicYear::create([
            'school_id'   => $schoolId,
            'name'        => '2026',
            'start_date'  => '2026-01-01',
            'end_date'    => '2026-12-31',
            'status'      => 1,
        ]);
        return StandardLink::create([
            'school_id'        => $schoolId,
            'section_id'       => $section->id,
            'standard_id'      => $standard->id,
            'academic_year_id' => $year->id,
            'status'           => 1,
            'stream'           => 'A',
        ]);
    }
}
