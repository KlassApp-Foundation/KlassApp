<?php

namespace Tests\Feature\Admin;

use App\Http\Middleware\MustBePrivilege;
use App\Http\Middleware\MustBeSchoolAdmin;
use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Approval;
use App\Models\AcademicYear;
use App\Models\ParentLinkRequest;
use App\Models\School;
use App\Models\Section;
use App\Models\Standard;
use App\Models\StandardLink;
use App\Models\Subject;
use App\Models\Task;
use App\Models\TeacherLeaveApplication;
use App\Models\Teacherlink;
use App\Models\LessonPlan;
use App\Models\User;
use App\Models\Userprofile;
use App\States\Approval\Approved;
use App\States\Approval\Pending;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Approvals inbox from the screens/approvals board: a pending-only list on the
 * Ledger table with the Show filter (All, Parent links, Changes, Leave,
 * Lesson plans, Tasks), link and change requests first, an opened-request
 * dialog, decline-with-a-reason, and the board's empty state. Marks stay on
 * their own pages.
 */
class ApprovalsInboxDesignSystemTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([VerifyCsrfToken::class, MustBeSchoolAdmin::class, MustBePrivilege::class]);

        DB::table('usergroups')->insert([
            ['id' => 3, 'name' => 'schooladmin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 5, 'name' => 'teacher', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 6, 'name' => 'student', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->school = School::create(['name' => 'Inbox School', 'email' => 'inbox@test.sch.ug', 'status' => 1]);
        $this->admin = User::factory()->create(['school_id' => $this->school->id, 'usergroup_id' => 3, 'name' => 'Inbox Admin']);
    }

    public function test_empty_inbox_uses_the_board_empty_state(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.approvals.inbox'));

        $response->assertOk();
        $response->assertSee('class="ds-empty-state"', false);
        $response->assertSee('No requests waiting', false);
        $response->assertSee('Parents ask to be linked to their children on WhatsApp, and staff ask for record changes.', false);
        $response->assertSee('Nothing waiting', false);
    }

    private function makeLinkRequest(User $student, string $phone = '+256700444000'): array
    {
        $linkRequest = ParentLinkRequest::create([
            'school_id' => $this->school->id,
            'phone' => $phone,
            'parent_name' => 'Inbox Parent',
            'child_name' => $student->name,
            'child_class' => 'P5',
            'school_name' => 'Inbox School',
            'suggested_student_id' => $student->id,
            'candidate_student_ids' => [$student->id],
            'status' => 'pending',
        ]);
        $approval = Approval::create([
            'approvable_type' => ParentLinkRequest::class,
            'approvable_id' => $linkRequest->id,
            'state' => Pending::class,
            'requested_by' => null,
            'comments' => $linkRequest->summaryLine(),
        ]);

        return [$linkRequest, $approval];
    }

    public function test_list_shows_board_columns_and_only_pending(): void
    {
        $student = User::factory()->create(['school_id' => $this->school->id, 'usergroup_id' => 6, 'name' => 'Candidate Child']);
        [$linkRequest, $approval] = $this->makeLinkRequest($student);

        // A resolved approval leaves the list.
        Approval::create([
            'approvable_type' => ParentLinkRequest::class,
            'approvable_id' => $linkRequest->id,
            'state' => Approved::class,
            'requested_by' => null,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.approvals.inbox'));
        $html = $response->getContent();

        $response->assertOk();
        $this->assertStringContainsString('ds-table-ledger', $html);
        foreach (['Request', 'From', 'About', 'Received', 'Check', 'Actions'] as $col) {
            $this->assertStringContainsString('data-label="'.$col.'"', $html);
        }
        $this->assertStringContainsString('approvals-open-'.$approval->id, $html);
        // One waiting request; the resolved one is not counted.
        $this->assertStringContainsString('1 waiting', $html);
        $this->assertStringContainsString('1 link request', $html);
        // A kind with nothing waiting is a dead filter — Changes (no approvable
        // type yet) is not offered, and neither are the empty staff kinds.
        $this->assertStringNotContainsString('Changes (', $html);
        $this->assertStringNotContainsString('Leave (', $html);
        $this->assertStringContainsString('Parent links (', $html);
        // Link rows read like the board: badge, parent, learner, check line, Open.
        $this->assertStringContainsString('>Link<', $html);
        $this->assertStringContainsString('Inbox Parent', $html);
        $this->assertStringContainsString('Candidate Child', $html);
        $this->assertStringContainsString('appr-chkl', $html);
        $this->assertStringContainsString('approvals-open-', $html);
        // No inline Approve/Reject on the row — actions live in the dialog.
        $this->assertStringNotContainsString('approvals.approve', str_replace('approvals.approve\'', '', $html));
    }

    public function test_leave_inbox_decisions_update_the_teacher_visible_record(): void
    {
        foreach (['approve' => 'approved', 'reject' => 'cancelled'] as $action => $status) {
            $teacher = User::factory()->create(['school_id' => $this->school->id, 'usergroup_id' => 5]);
            $leave = TeacherLeaveApplication::create([
                'school_id' => $this->school->id,
                'academic_year_id' => 1,
                'user_id' => $teacher->id,
                'from_date' => '2026-12-18',
                'to_date' => '2026-12-18',
                'remarks' => 'Clinic appointment',
                'status' => 'pending',
            ]);
            $approval = $leave->approvals()->create(['state' => Pending::class, 'requested_by' => $teacher->id]);

            $this->actingAs($this->admin)
                ->post(route('admin.approvals.'.$action, $approval), ['comments' => 'Reviewed by the school'])
                ->assertRedirect();

            $leave->refresh();
            $approval->refresh();
            $this->assertSame($status, $leave->status);
            $this->assertSame($this->admin->id, $leave->approved_by);
            $this->assertSame('Reviewed by the school', $leave->comments);
            $this->assertSame(now()->toDateString(), substr((string) $leave->approved_on, 0, 10));
            $this->assertInstanceOf($action === 'approve' ? Approved::class : \App\States\Approval\Rejected::class, $approval->state);

            $this->actingAs($this->admin)
                ->post(route('admin.approvals.'.$action, $approval), ['comments' => 'Repeated decision'])
                ->assertRedirect();
            $this->assertSame('Reviewed by the school', $leave->fresh()->comments);
        }
    }

    public function test_filter_limits_the_list_to_the_kind(): void
    {
        $student = User::factory()->create(['school_id' => $this->school->id, 'usergroup_id' => 6, 'name' => 'Link Child']);
        $this->makeLinkRequest($student);

        $teacher = User::factory()->create(['school_id' => $this->school->id, 'usergroup_id' => 5, 'name' => 'Leave Teacher']);
        $leave = TeacherLeaveApplication::create([
            'school_id' => $this->school->id,
            'academic_year_id' => 1,
            'user_id' => $teacher->id,
            'from_date' => '2026-12-10',
            'to_date' => '2026-12-11',
            'reason_id' => null,
            'remarks' => 'Family matter',
            'status' => 'pending',
        ]);
        Approval::create([
            'approvable_type' => TeacherLeaveApplication::class,
            'approvable_id' => $leave->id,
            'state' => Pending::class,
            'requested_by' => $teacher->id,
        ]);

        $all = $this->actingAs($this->admin)->get(route('admin.approvals.inbox'));
        $all->assertSee('LEAVE TEACHER', false);
        $all->assertSee('Inbox Parent', false);

        $linksOnly = $this->actingAs($this->admin)->get(route('admin.approvals.inbox', ['show' => 'link']));
        $linksOnly->assertSee('Inbox Parent', false);
        $linksOnly->assertDontSee('LEAVE TEACHER', false);

        $leaveOnly = $this->actingAs($this->admin)->get(route('admin.approvals.inbox', ['show' => 'leave']));
        $leaveOnly->assertSee('LEAVE TEACHER', false);
        $leaveOnly->assertDontSee('Inbox Parent', false);
    }

    public function test_open_request_renders_the_dialog_and_decline_step(): void
    {
        $student = User::factory()->create(['school_id' => $this->school->id, 'usergroup_id' => 6, 'name' => 'Open Child']);
        [$linkRequest, $approval] = $this->makeLinkRequest($student);

        $opened = $this->actingAs($this->admin)->get(route('admin.approvals.inbox', ['approval' => $approval->id]));
        $html = $opened->getContent();
        $opened->assertOk();
        $this->assertStringContainsString('approvals-scr', $html);
        $this->assertStringContainsString('Link Inbox Parent to Open Child?', $html);
        $this->assertStringContainsString('approvals-approve', $html);
        $this->assertStringContainsString('approvals-decline', $html);
        $this->assertStringContainsString('Link parent', $html);

        $decline = $this->actingAs($this->admin)->get(route('admin.approvals.inbox', ['approval' => $approval->id, 'decline' => 1]));
        $html = $decline->getContent();
        $this->assertStringContainsString('Decline this request?', $html);
        $this->assertStringContainsString('approvals-reason-pick', $html);
        $this->assertStringContainsString('gets this on WhatsApp', $html);
        $this->assertStringContainsString('approvals-decline-submit', $html);
    }

    public function test_reject_accepts_the_reason_fields_without_js(): void
    {
        $student = User::factory()->create(['school_id' => $this->school->id, 'usergroup_id' => 6, 'name' => 'NoJs Child']);
        [$linkRequest, $approval] = $this->makeLinkRequest($student);

        // No comments field filled — the selected reason option carries it.
        $response = $this->actingAs($this->admin)->post(route('admin.approvals.reject', $approval), [
            'reason_pick' => 'nomatch',
        ]);
        $response->assertRedirect(route('admin.approvals.inbox', ['show' => 'all']));
        $this->assertSame('We could not confirm you are a parent of this learner.', $approval->fresh()->comments);

        // A custom reason wins over the canned options.
        $approval2 = Approval::create([
            'approvable_type' => ParentLinkRequest::class,
            'approvable_id' => $this->makeLinkRequest($student, '+256700444001')[0]->id,
            'state' => Pending::class,
        ]);
        $response = $this->actingAs($this->admin)->post(route('admin.approvals.reject', $approval2), [
            'reason_pick' => 'other',
            'reason_text' => 'Custom typed reason',
        ]);
        $response->assertRedirect();
        $this->assertSame('Custom typed reason', $approval2->fresh()->comments);
    }



    public function test_task_and_lesson_approvals_use_the_same_layout(): void
    {
        $teacher = User::factory()->create(['school_id' => $this->school->id, 'usergroup_id' => 5, 'name' => 'Plan Teacher']);
        Userprofile::factory()->create(['user_id' => $teacher->id, 'usergroup_id' => 5, 'school_id' => $this->school->id, 'firstname' => 'Plan', 'lastname' => 'Teacher']);

        $ay = AcademicYear::create(['school_id' => $this->school->id, 'name' => '2026', 'description' => 'Test year', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 1]);
        $standard = Standard::create(['school_id' => $this->school->id, 'name' => 'P1', 'order' => 1, 'status' => 1]);
        $section = Section::create(['school_id' => $this->school->id, 'name' => 'A', 'status' => 1]);
        $link = StandardLink::create([
            'school_id' => $this->school->id,
            'academic_year_id' => $ay->id,
            'standard_id' => $standard->id,
            'section_id' => $section->id,
            'status' => 1,
        ]);
        $subject = Subject::create([
            'school_id' => $this->school->id,
            'academic_year_id' => $ay->id,
            'standard_id' => $standard->id,
            'section_id' => $section->id,
            'name' => 'Math',
            'status' => 1,
        ]);
        $teacherLink = Teacherlink::create([
            'school_id' => $this->school->id,
            'academic_year_id' => $ay->id,
            'standardLink_id' => $link->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
        ]);
        $plan = LessonPlan::create([
            'school_id' => $this->school->id,
            'teacher_link_id' => $teacherLink->id,
            'unit_no' => '1',
            'unit_name' => 'Unit 1',
            'title' => 'Fractions week 3',
            'duration' => '00:40:00',
            'description' => 'Fractions of a whole',
            'status' => 'pending',
        ]);
        $planApproval = Approval::create([
            'approvable_type' => LessonPlan::class,
            'approvable_id' => $plan->id,
            'state' => Pending::class,
            'requested_by' => $teacher->id,
        ]);

        $task = Task::create([
            'school_id' => $this->school->id,
            'academic_year_id' => $ay->id,
            'user_id' => $teacher->id,
            'title' => 'Update phone on record',
            'task_date' => '2026-12-20 09:00:00',
            'reminder' => 'one_day_before_the_task',
            'to_do_list' => 'Parent asked for the new number on file',
            'type' => 'self',
            'task_status' => 0,
            'task_flag' => 2,
        ]);
        Approval::create([
            'approvable_type' => Task::class,
            'approvable_id' => $task->id,
            'state' => Pending::class,
            'requested_by' => $teacher->id,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.approvals.inbox'));
        $response->assertSee('Fractions week 3', false);
        $response->assertSee('Update phone on record', false);
        $response->assertSee('Lesson plan', false);
        $response->assertSee('PLAN TEACHER', false);

        $opened = $this->actingAs($this->admin)->get(route('admin.approvals.inbox', ['approval' => $planApproval->id]));
        $opened->assertSee('Approve the lesson plan', false);
        $opened->assertSee('Approve plan', false);
    }



}
