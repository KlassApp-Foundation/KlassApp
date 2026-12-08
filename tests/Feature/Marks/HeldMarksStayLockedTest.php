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
 * Once a sitting's release is scheduled, sending or released, its marks are not returned or reopened
 * subject by subject from Mark submissions: the page offers neither, and the server refuses both.
 * The correction on the release itself still works (ApproveReturnReleasePhoneTest covers it).
 */
class HeldMarksStayLockedTest extends TestCase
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
            'name' => 'Held Marks Demo', 'slug' => 'held-marks-demo', 'email' => 'held@example.test',
            'phone' => '+256700123456', 'status' => 1, 'registration_country' => 'Uganda',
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
            'school_id' => $this->school->id, 'usergroup_id' => 5, 'email' => 'teacher@held.test', 'status' => 'active',
        ]);
        $this->admin = User::factory()->create([
            'school_id' => $this->school->id, 'usergroup_id' => 3, 'email' => 'admin@held.test', 'status' => 'active',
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

    private function tryReturnAndReopen(): void
    {
        $fields = ['class_id' => $this->section->id, 'subject_id' => $this->subject->id];
        $this->actingAs($this->admin)
            ->from(route('admin.marks.submissions.show', $this->exam))
            ->post(route('admin.marks.submissions.reject', $this->exam), $fields + ['return_reason' => 'Please recheck these marks.'])
            ->assertSessionHasErrors('submission');
        $this->actingAs($this->admin)
            ->from(route('admin.marks.submissions.show', $this->exam))
            ->post(route('admin.marks.submissions.reopen', $this->exam), $fields + ['reopen_reason' => 'Please recheck these marks.'])
            ->assertSessionHasErrors('submission');
    }

    private function assertStillApprovedAndLocked(): void
    {
        $row = ExamMarksSubmission::query()->firstOrFail();
        $this->assertSame('locked', $row->status);
        $this->assertSame('approved', $row->approval_status);
    }

    public function test_released_marks_cannot_be_returned_or_reopened_from_mark_submissions(): void
    {
        $release = $this->release(MarksRelease::STATUS_RELEASED);

        $page = $this->actingAs($this->admin)->get(route('admin.marks.submissions.show', $this->exam))->assertOk()->getContent();
        $this->assertStringNotContainsString('data-testid="marks-reopen-form"', $page);
        $this->assertStringNotContainsString("getElementById('return-", $page);
        $this->assertStringContainsString('data-testid="held-by-release"', $page);
        $this->assertStringContainsString(route('admin.marks.releases.show', $release->id), $page);

        $this->tryReturnAndReopen();
        $this->assertStillApprovedAndLocked();
    }

    public function test_scheduled_marks_cannot_be_returned_or_reopened_from_mark_submissions(): void
    {
        $this->release(MarksRelease::STATUS_SCHEDULED);

        $page = $this->actingAs($this->admin)->get(route('admin.marks.submissions.show', $this->exam))->assertOk()->getContent();
        $this->assertStringNotContainsString('data-testid="marks-reopen-form"', $page);
        $this->assertStringContainsString('the release is scheduled', $page);

        $this->tryReturnAndReopen();
        $this->assertStillApprovedAndLocked();
    }

    public function test_a_school_wide_release_holds_every_class(): void
    {
        $this->release(MarksRelease::STATUS_SENDING, 'school');

        $this->tryReturnAndReopen();
        $this->assertStillApprovedAndLocked();
    }

    public function test_marks_with_no_live_release_for_their_class_can_still_be_reopened(): void
    {
        $this->release(MarksRelease::STATUS_RELEASED, 'class', $this->otherLink);
        $this->release(MarksRelease::STATUS_CANCELLED);

        $page = $this->actingAs($this->admin)->get(route('admin.marks.submissions.show', $this->exam))->assertOk()->getContent();
        $this->assertStringContainsString('data-testid="marks-reopen-form"', $page);

        $this->actingAs($this->admin)
            ->post(route('admin.marks.submissions.reopen', $this->exam), [
                'class_id' => $this->section->id, 'subject_id' => $this->subject->id, 'reopen_reason' => 'Recount before any release.',
            ])
            ->assertSessionHasNoErrors();
        $this->assertSame('reopened', ExamMarksSubmission::query()->value('status'));
    }
}
