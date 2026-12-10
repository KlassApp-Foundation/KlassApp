<?php

namespace Tests\Feature\Marks;

use App\Enums\ToshiMode;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Academics\Exam;
use App\Models\Academics\ExamMarksSubmission;
use App\Models\MarksRelease;
use App\Models\School;
use App\Models\Section;
use App\Models\Standard;
use App\Models\StandardLink;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * A scheduled release can be cancelled or moved to another time (R7 state 3). Cancelling frees the
 * sitting's marks; changing the time keeps them locked. A release that has started cannot be either.
 */
class ScheduledReleaseCancelAndChangeTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $admin;

    private User $teacher;

    private Exam $exam;

    private Section $section;

    private Section $otherSection;

    private Subject $subject;

    private StandardLink $link;

    private StandardLink $otherLink;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $this->withoutMiddleware(\App\Http\Middleware\MustBePrivilege::class);

        DB::table('usergroups')->insert([
            ['id' => 3, 'name' => 'schooladmin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 5, 'name' => 'teacher', 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('exam_types')->insert([
            ['id' => 1, 'name' => 'Mid Term', 'code' => 'MID', 'contributes_to_report_total' => 0, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->school = School::create([
            'name' => 'Cancel Release Demo', 'slug' => 'cancel-release-demo', 'email' => 'cancel@example.test',
            'phone' => '+256700123457', 'status' => 1, 'registration_country' => 'Uganda',
            'toshi_mode' => ToshiMode::Preview, 'toshi_enabled' => 0,
        ]);
        $year = AcademicYear::create([
            'school_id' => $this->school->id, 'name' => '2026', 'description' => 'y',
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 1,
        ]);
        $term = AcademicTerm::create([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id,
            'name' => 'Term 2', 'starts_on' => '2026-05-01', 'ends_on' => '2026-08-01', 'status' => 'current',
        ]);
        $standard = Standard::create(['school_id' => $this->school->id, 'name' => 'primary', 'order' => 1, 'status' => 1]);
        $this->section = Section::create(['school_id' => $this->school->id, 'name' => 'P.1', 'status' => 1]);
        $this->otherSection = Section::create(['school_id' => $this->school->id, 'name' => 'P.2', 'status' => 1]);
        $this->teacher = User::factory()->create([
            'school_id' => $this->school->id, 'usergroup_id' => 5, 'email' => 'teacher@cancel.test', 'status' => 'active',
        ]);
        $this->admin = User::factory()->create([
            'school_id' => $this->school->id, 'usergroup_id' => 3, 'email' => 'admin@cancel.test', 'status' => 'active',
        ]);
        $this->subject = Subject::create([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'standard_id' => $standard->id,
            'section_id' => $this->section->id, 'name' => 'English', 'type' => 'core',
        ]);
        $this->exam = Exam::create([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'academic_term_id' => $term->id,
            'standard_id' => $standard->id, 'section_id' => $this->section->id, 'subject_id' => $this->subject->id,
            'teacher_id' => $this->teacher->id, 'exam_type_id' => 1, 'status' => 'undone',
        ]);
        $this->link = StandardLink::create([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id,
            'standard_id' => $standard->id, 'section_id' => $this->section->id, 'status' => 1,
        ]);
        $this->otherLink = StandardLink::create([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id,
            'standard_id' => $standard->id, 'section_id' => $this->otherSection->id, 'status' => 1,
        ]);
        ExamMarksSubmission::create([
            'school_id' => $this->school->id, 'exam_id' => $this->exam->id, 'class_id' => $this->section->id,
            'subject_id' => $this->subject->id, 'teacher_id' => $this->teacher->id,
            'status' => 'locked', 'approval_status' => 'approved', 'submitted_at' => now(), 'approved_at' => now(),
        ]);
    }

    private function release(string $status, string $scope = 'class', ?StandardLink $link = null): MarksRelease
    {
        return MarksRelease::create([
            'school_id' => $this->school->id, 'exam_id' => $this->exam->id, 'scope' => $scope,
            'standard_link_id' => $scope === 'class' ? ($link ?? $this->link)->id : null,
            'scheduled_at' => now()->addDay(),
            'released_at' => $status === MarksRelease::STATUS_RELEASED ? now() : null,
            'status' => $status, 'created_by' => $this->admin->id, 'timezone' => 'Africa/Kampala', 'whatsapp_send' => false,
        ]);
    }

    public function test_cancelling_a_scheduled_release_unlocks_the_marks(): void
    {
        $release = $this->release(MarksRelease::STATUS_SCHEDULED);

        $this->actingAs($this->admin)
            ->post(route('admin.marks.releases.cancel', $release->id))
            ->assertRedirect(route('admin.marks.releases.show', $release->id))
            ->assertSessionHas('status', 'Schedule cancelled. Nothing was sent, and the marks can be changed again.');

        $this->assertSame(MarksRelease::STATUS_CANCELLED, $release->fresh()->status);
        $page = $this->actingAs($this->admin)->get(route('admin.marks.submissions.show', $this->exam))->assertOk()->getContent();
        $this->assertStringContainsString('data-testid="marks-reopen-form"', $page);
    }

    public function test_changing_the_time_keeps_the_release_scheduled_and_the_marks_locked(): void
    {
        $release = $this->release(MarksRelease::STATUS_SCHEDULED);
        $local = now('Africa/Kampala')->addDays(3)->setTime(7, 0);

        $this->actingAs($this->admin)
            ->post(route('admin.marks.releases.schedule', $release->id), ['when' => 'later', 'scheduled_for' => $local->format('Y-m-d\TH:i')])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.marks.releases.show', $release->id));

        $release->refresh();
        $this->assertSame(MarksRelease::STATUS_SCHEDULED, $release->status);
        $this->assertSame($local->copy()->setTimezone('UTC')->format('Y-m-d H:i'), $release->scheduled_at->format('Y-m-d H:i'));
        $page = $this->actingAs($this->admin)->get(route('admin.marks.submissions.show', $this->exam))->assertOk()->getContent();
        $this->assertStringContainsString('the release is scheduled', $page);
    }

    public function test_a_past_time_is_refused(): void
    {
        $release = $this->release(MarksRelease::STATUS_SCHEDULED);
        $before = $release->fresh()->getRawOriginal('scheduled_at');

        $this->actingAs($this->admin)
            ->post(route('admin.marks.releases.schedule', $release->id), ['when' => 'later', 'scheduled_for' => now('Africa/Kampala')->subDay()->format('Y-m-d\TH:i')])
            ->assertSessionHasErrors(['scheduled_for' => 'Choose a time in the future, or release now.']);

        $this->assertSame($before, $release->fresh()->getRawOriginal('scheduled_at'));
    }

    public function test_a_release_that_has_started_cannot_be_cancelled_or_changed(): void
    {
        $release = $this->release(MarksRelease::STATUS_RELEASED);

        $this->actingAs($this->admin)
            ->post(route('admin.marks.releases.cancel', $release->id))
            ->assertSessionHasErrors(['release' => 'Only a scheduled release can be cancelled or changed.']);
        $this->actingAs($this->admin)
            ->post(route('admin.marks.releases.schedule', $release->id), ['when' => 'now'])
            ->assertSessionHasErrors('release');

        $this->assertSame(MarksRelease::STATUS_RELEASED, $release->fresh()->status);
    }

    public function test_another_schools_admin_gets_not_found(): void
    {
        $release = $this->release(MarksRelease::STATUS_SCHEDULED);
        $other = School::create([
            'name' => 'Other Cancel School', 'slug' => 'other-cancel-school', 'email' => 'other-cancel@example.test',
            'phone' => '+256700123458', 'status' => 1, 'registration_country' => 'Uganda',
            'toshi_mode' => ToshiMode::Preview, 'toshi_enabled' => 0,
        ]);
        // The outsider can release in their own school, so only the school scope stops them.
        $otherYear = AcademicYear::create([
            'school_id' => $other->id, 'name' => '2026', 'description' => 'y',
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 1,
        ]);
        StandardLink::create([
            'school_id' => $other->id, 'academic_year_id' => $otherYear->id,
            'standard_id' => Standard::create(['school_id' => $other->id, 'name' => 'primary', 'order' => 1, 'status' => 1])->id,
            'section_id' => Section::create(['school_id' => $other->id, 'name' => 'P.1', 'status' => 1])->id, 'status' => 1,
        ]);
        $outsider = User::factory()->create(['school_id' => $other->id, 'usergroup_id' => 3, 'status' => 'active']);

        $this->actingAs($outsider)->post(route('admin.marks.releases.cancel', $release->id))->assertNotFound();
        $this->actingAs($outsider)->post(route('admin.marks.releases.schedule', $release->id), ['when' => 'now'])->assertNotFound();
        $this->assertSame(MarksRelease::STATUS_SCHEDULED, $release->fresh()->status);
    }

    public function test_the_scheduled_page_offers_cancel_and_change(): void
    {
        $release = $this->release(MarksRelease::STATUS_SCHEDULED);

        $this->actingAs($this->admin)->get(route('admin.marks.releases.show', $release->id))
            ->assertOk()
            ->assertSee('Release scheduled for')
            ->assertSee('Marks are locked until then')
            ->assertSee('data-testid="release-cancel"', false)
            ->assertSee('data-testid="release-change"', false)
            ->assertSee(route('admin.marks.releases.cancel', $release->id), false);
    }

    /** Finding 8: an immediate release shows when it was released, and nothing about a schedule. */
    public function test_an_immediate_release_shows_its_release_time_and_no_schedule(): void
    {
        $release = $this->release(MarksRelease::STATUS_RELEASED);
        $release->forceFill([
            'scheduled_at' => \Carbon\CarbonImmutable::parse('2026-10-28 08:15:00', 'UTC'), 'released_at' => \Carbon\CarbonImmutable::parse('2026-10-28 08:15:00', 'UTC'),
            'result' => ['sent' => 0, 'skipped' => 3, 'messages' => [
                ['student' => 'A1', 'name' => 'Amina Pupil', 'class' => 'P.1', 'to' => null, 'status' => 'skipped', 'reason' => 'No number is following this student'],
            ], 'reasons' => ['No number is following this student' => 3]],
        ])->save();

        $page = $this->actingAs($this->admin)->get(route('admin.marks.releases.show', $release->id))->assertOk()->getContent();

        $this->assertStringContainsString('Released at 11:15 on Wednesday 28 October', $page);
        $this->assertStringNotContainsString('Scheduled', $page);
        $this->assertStringNotContainsString('data-testid="release-cancel"', $page);
        // Finding 5: WhatsApp was off and nothing was sent, so the page says nothing about messages.
        $this->assertStringContainsString('data-testid="release-whatsapp">WhatsApp off<', $page);
        $this->assertStringNotContainsString('No number is following this student', $page);
        $this->assertStringNotContainsString('Amina Pupil', $page);
        $this->assertStringNotContainsString('more</', $page);
    }
}
