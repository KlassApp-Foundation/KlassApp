<?php

namespace App\Services\Approvals;

use App\Helpers\WhatsAppPhoneHelper;
use App\Models\Approval;
use App\Models\LessonPlan;
use App\Models\ParentLinkRequest;
use App\Models\StudentParentLink;
use App\Models\Task;
use App\Models\TeacherLeaveApplication;
use App\Models\User;
use App\Services\WhatsApp\LinkRequestBoard;
use App\Services\WhatsApp\ParentLinkRequestService;
use Illuminate\Support\Collection;

/**
 * Read side of the Approvals inbox (board: screens/approvals). Turns each
 * pending Approval into the board's row shape — Request badge, From, About,
 * Received, Check — and the opened-request dialog data.
 *
 * Kinds: `link` (ParentLinkRequest), `leave` (TeacherLeaveApplication),
 * `lesson` (LessonPlan), `task` (Task). The board's `change` bucket has no
 * approvable type yet — the filter option stays for parity with the board,
 * and record-change requests land in it when a type exists.
 */
class ApprovalInbox
{
    public const KINDS = ['link', 'change', 'leave', 'lesson', 'task'];

    /** Board order: link and change requests first, then the staff types. */
    private const SORT_GROUPS = ['link' => 0, 'change' => 1, 'leave' => 2, 'lesson' => 3, 'task' => 4];

    private const SHOW_LABELS = [
        'link' => 'Parent links',
        'change' => 'Changes',
        'leave' => 'Leave',
        'lesson' => 'Lesson plans',
        'task' => 'Tasks',
    ];

    private const BADGES = [
        'link' => 'Link',
        'change' => 'Change',
        'leave' => 'Leave',
        'lesson' => 'Lesson plan',
        'task' => 'Task',
    ];

    /** Decline-reason options for a link request (the board's three choices). */
    public const LINK_REASONS = [
        'nomatch' => 'We could not confirm you are a parent of this learner.',
        'office' => 'Please come to the school office with an ID.',
        'other' => 'Another reason (write it below)',
    ];

    public static function showKey(?string $show): string
    {
        $show = (string) $show;

        return in_array($show, self::KINDS, true) ? $show : 'all';
    }

    /**
     * One row per pending approval for the table, in board order. Link rows
     * reuse LinkRequestBoard (same data as the WhatsApp page).
     *
     * @param  Collection<int, Approval>  $approvals
     * @return array{kind:string,badge:string,from_name:string,from_sub:string,about_name:string,about_sub:string,received:string,check:array{tone:string,text:string},sort_group:int,id:int}
     */
    public static function rowFor(Approval $approval): array
    {
        $approvable = $approval->approvable;
        $kind = self::kindFor($approvable);
        $row = [
            'id' => (int) $approval->id,
            'kind' => $kind,
            'badge' => self::BADGES[$kind] ?? 'Request',
            'from_name' => $approval->requester?->FullName ?? ($approval->requester?->name ?? 'Request'),
            'from_sub' => '',
            'about_name' => '',
            'about_sub' => '',
            'received' => $approval->created_at?->format('j F, H:i') ?? '',
            'check' => ['tone' => 'neutral', 'text' => ''],
            'sort_group' => self::SORT_GROUPS[$kind] ?? 5,
        ];

        if ($approvable instanceof ParentLinkRequest) {
            return self::linkRow($approvable, $row);
        }
        if ($approvable instanceof TeacherLeaveApplication) {
            return self::leaveRow($approvable, $row);
        }
        if ($approvable instanceof LessonPlan) {
            return self::lessonRow($approvable, $row);
        }
        if ($approvable instanceof Task) {
            return self::taskRow($approvable, $row);
        }

        $row['from_name'] = 'Request';
        $row['from_sub'] = class_basename($approvable ?? 'Unknown');

        return $row;
    }

    /**
     * Per-kind pending counts plus `all`, for the status line and the Show
     * select options ("Link requests (3)").
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array<string, int>
     */
    public static function countsFor(Collection $rows): array
    {
        $counts = ['all' => $rows->count()];
        foreach (self::KINDS as $kind) {
            $counts[$kind] = $rows->where('kind', $kind)->count();
        }

        return $counts;
    }

    /** @return array<string, string> show key => option label with count */
    public static function showOptions(array $counts): array
    {
        $options = ['all' => 'All requests ('.$counts['all'].')'];
        foreach (self::KINDS as $kind) {
            // A kind with nothing waiting is a dead filter — hide it until a
            // request of that type exists (Changes has no approvable type yet).
            if ($counts[$kind] === 0) {
                continue;
            }
            $options[$kind] = self::SHOW_LABELS[$kind].' ('.$counts[$kind].')';
        }

        return $options;
    }

    public static function showLabel(string $kind): string
    {
        return self::SHOW_LABELS[$kind] ?? 'requests';
    }

    /**
     * The opened-request dialog (detail or decline step) for one pending
     * approval already verified to belong to the school.
     *
     * @return array<string, mixed>
     */
    public static function detailFor(Approval $approval, bool $decline = false): array
    {
        $approvable = $approval->approvable;
        $kind = self::kindFor($approvable);
        $detail = [
            'id' => (int) $approval->id,
            'kind' => $kind,
            'decline' => $decline,
            'title' => 'Review this request?',
            'text' => '',
            'fields' => [],
            'check' => ['tone' => 'neutral', 'text' => ''],
            'approve_label' => 'Approve',
            'whatsapp_preview' => null,
            'reason_options' => null,
            'needs_student' => false,
            'candidate_students' => collect(),
            'link_request' => null,
        ];

        if ($approvable instanceof ParentLinkRequest) {
            return self::linkDetail($approvable, $detail);
        }
        if ($approvable instanceof TeacherLeaveApplication) {
            return self::leaveDetail($approvable, $detail);
        }
        if ($approvable instanceof LessonPlan) {
            return self::lessonDetail($approvable, $detail);
        }
        if ($approvable instanceof Task) {
            return self::taskDetail($approvable, $detail);
        }

        return $detail;
    }

    private static function kindFor(mixed $approvable): string
    {
        return match (true) {
            $approvable instanceof ParentLinkRequest => 'link',
            $approvable instanceof TeacherLeaveApplication => 'leave',
            $approvable instanceof LessonPlan => 'lesson',
            $approvable instanceof Task => 'task',
            default => 'other',
        };
    }

    private static function linkRow(ParentLinkRequest $request, array $row): array
    {
        $row['from_name'] = $request->cardParentName() !== ''
            ? $request->cardParentName()
            : WhatsAppPhoneHelper::readable((string) $request->phone);
        $row['from_sub'] = WhatsAppPhoneHelper::readable((string) $request->phone)
            .' · '.($request->sourceKey() === 'form' ? 'link form' : 'on WhatsApp');
        $row['about_name'] = $request->child_name !== '' ? $request->child_name : 'Student not named';
        $row['about_sub'] = trim(implode(' · ', array_filter([
            self::klsNumber($request->suggested_student_id),
            $request->child_class,
        ]))) ?: 'Class not named';
        $row['check'] = self::linkCheck($request);

        return $row;
    }

    private static function leaveRow(TeacherLeaveApplication $leave, array $row): array
    {
        $leave->loadMissing(['teacher', 'leaveType', 'absentReason']);
        $row['from_name'] = $leave->teacher?->FullName ?? ($leave->teacher?->name ?? 'Teacher');
        $row['from_sub'] = 'Teacher';
        $row['about_name'] = $leave->leaveType?->name ?? 'Leave';
        $row['about_sub'] = self::dateRange($leave->from_date, $leave->to_date);
        $row['check'] = trim((string) $leave->remarks) !== ''
            ? ['tone' => 'ok', 'text' => 'Reason given']
            : ['tone' => 'warn', 'text' => 'No reason given'];

        return $row;
    }

    private static function lessonRow(LessonPlan $plan, array $row): array
    {
        $plan->loadMissing(['teacherlink.teacher', 'teacherlink.subject', 'teacherlink.standardLink.section']);
        $teacher = $plan->teacherlink?->teacher;
        $row['from_name'] = $teacher?->FullName ?? ($teacher?->name ?? 'Teacher');
        $row['from_sub'] = trim('Teacher'.($plan->teacherlink?->subject ? ' · '.$plan->teacherlink->subject->name : ''));
        $row['about_name'] = $plan->title ?: ($plan->unit_name ?: 'Lesson plan');
        $row['about_sub'] = trim(implode(' · ', array_filter([
            $plan->teacherlink?->subject?->name,
            $plan->teacherlink?->standardLink?->StandardSection,
        ]))) ?: 'Class not named';
        $row['check'] = ['tone' => 'ok', 'text' => 'Submitted for review'];

        return $row;
    }

    private static function taskRow(Task $task, array $row): array
    {
        $creator = $task->user_id ? User::find($task->user_id) : null;
        $row['from_name'] = $creator?->FullName ?? ($creator?->name ?? 'Staff');
        $row['from_sub'] = 'Staff';
        $row['about_name'] = $task->title ?: 'Task';
        $row['about_sub'] = $task->task_date ? 'Due '.$task->task_date->format('j F') : '';
        $row['check'] = trim((string) $task->to_do_list) !== ''
            ? ['tone' => 'ok', 'text' => 'Details given']
            : ['tone' => 'warn', 'text' => 'No details given'];

        return $row;
    }

    private static function linkDetail(ParentLinkRequest $request, array $detail): array
    {
        $parent = $request->cardParentName() !== ''
            ? $request->cardParentName()
            : WhatsAppPhoneHelper::readable((string) $request->phone);
        $child = $request->child_name !== '' ? $request->child_name : 'this learner';
        $detail['title'] = "Link {$parent} to {$child}?";
        $detail['text'] = "{$parent} asked on {$request->created_at?->format('j F \\a\\t H:i')} to get {$child}'s results and notices.";
        $detail['fields'] = [
            'Parent' => $parent.($request->sourceLabel() !== '' ? ' · '.$request->sourceLabel() : ''),
            'Phone' => WhatsAppPhoneHelper::readable((string) $request->phone).' (the number they wrote from)',
            'Learner' => trim(implode(' · ', array_filter([
                $child,
                self::klsNumber($request->suggested_student_id),
                $request->child_class,
            ]))) ?: $child,
            'Check' => '',
        ];
        $detail['check'] = self::linkCheck($request);
        $detail['approve_label'] = 'Link parent';
        $detail['needs_student'] = true;
        $detail['link_request'] = $request;
        $detail['candidate_students'] = self::candidateStudents($request);
        $detail['whatsapp_preview'] = 'link';
        $detail['reason_options'] = self::LINK_REASONS;

        return $detail;
    }

    private static function leaveDetail(TeacherLeaveApplication $leave, array $detail): array
    {
        $leave->loadMissing(['teacher', 'leaveType', 'absentReason']);
        $name = $leave->teacher?->FullName ?? ($leave->teacher?->name ?? 'the teacher');
        $what = $leave->leaveType?->name ?? 'leave';
        $detail['title'] = "Approve {$what} for {$name}?";
        $detail['text'] = "{$name} asked for {$what} on {$leave->created_at?->format('j F \\a\\t H:i')}.";
        $detail['fields'] = [
            'Teacher' => $name,
            'Leave' => $what.($leave->absentReason ? ' · '.$leave->absentReason->name : ''),
            'Dates' => self::dateRange($leave->from_date, $leave->to_date),
            'Reason given' => trim((string) $leave->remarks) !== '' ? $leave->remarks : 'No reason given',
            'Check' => '',
        ];
        $detail['check'] = trim((string) $leave->remarks) !== ''
            ? ['tone' => 'ok', 'text' => 'Reason given']
            : ['tone' => 'warn', 'text' => 'No reason given'];
        $detail['approve_label'] = 'Approve leave';

        return $detail;
    }

    private static function lessonDetail(LessonPlan $plan, array $detail): array
    {
        $plan->loadMissing(['teacherlink.teacher', 'teacherlink.subject', 'teacherlink.standardLink.section']);
        $teacher = $plan->teacherlink?->teacher;
        $name = $teacher?->FullName ?? ($teacher?->name ?? 'the teacher');
        $what = $plan->title ?: ($plan->unit_name ?: 'this lesson plan');
        $detail['title'] = "Approve the lesson plan {$what}?";
        $detail['text'] = "{$name} submitted it on {$plan->created_at?->format('j F \\a\\t H:i')}.";
        $detail['fields'] = [
            'Teacher' => $name,
            'Subject' => $plan->teacherlink?->subject?->name ?? 'Not named',
            'Class' => $plan->teacherlink?->standardLink?->StandardSection ?? 'Not named',
            'Plan' => $what,
            'Check' => '',
        ];
        $detail['check'] = ['tone' => 'ok', 'text' => 'Submitted for review'];
        $detail['approve_label'] = 'Approve plan';

        return $detail;
    }

    private static function taskDetail(Task $task, array $detail): array
    {
        $creator = $task->user_id ? User::find($task->user_id) : null;
        $name = $creator?->FullName ?? ($creator?->name ?? 'Staff');
        $what = $task->title ?: 'this task';
        $detail['title'] = "Approve the task {$what}?";
        $detail['text'] = "Sent on {$task->created_at?->format('j F \\a\\t H:i')}.";
        $detail['fields'] = [
            'Requested by' => $name,
            'Task' => $what,
            'Due' => $task->task_date ? $task->task_date->format('j F') : 'No date',
            'Details' => trim((string) $task->to_do_list) !== '' ? $task->to_do_list : 'No details given',
            'Check' => '',
        ];
        $detail['check'] = trim((string) $task->to_do_list) !== ''
            ? ['tone' => 'ok', 'text' => 'Details given']
            : ['tone' => 'warn', 'text' => 'No details given'];
        $detail['approve_label'] = 'Approve task';

        return $detail;
    }

    /**
     * The board's Check line: does the number the parent wrote from match a
     * parent phone already on the learner's record?
     *
     * @return array{tone:string,text:string}
     */
    private static function linkCheck(ParentLinkRequest $request): array
    {
        $studentId = (int) ($request->suggested_student_id ?? 0);
        if ($studentId < 1) {
            $ids = array_map('intval', (array) ($request->candidate_student_ids ?? []));
            if (count($ids) === 1) {
                $studentId = $ids[0];
            }
        }
        if ($studentId < 1) {
            return ['tone' => 'warn', 'text' => 'No learner chosen yet'];
        }

        $phones = StudentParentLink::query()
            ->where('student_id', $studentId)
            ->where('status', 1)
            ->whereNotNull('parent_id')
            ->pluck('parent_id');
        $parentPhones = User::query()
            ->whereIn('id', $phones)
            ->pluck('mobile_no')
            ->map(fn ($p) => WhatsAppPhoneHelper::normaliseInternational((string) $p))
            ->filter()
            ->values();

        if ($parentPhones->isEmpty()) {
            return ['tone' => 'warn', 'text' => 'No parent phone on the record'];
        }

        $requestPhone = WhatsAppPhoneHelper::normaliseInternational((string) $request->phone);
        $person = self::learnerFirstName($request->child_name);

        return $requestPhone !== null && $parentPhones->contains($requestPhone)
            ? ['tone' => 'ok', 'text' => "This phone is the parent phone on {$person}'s record"]
            : ['tone' => 'err', 'text' => 'Phone differs from the record'];
    }

    private static function klsNumber(?int $studentId): ?string
    {
        if (! $studentId) {
            return null;
        }
        $number = User::query()->whereKey($studentId)->value('registration_number');

        return $number ? (string) $number : null;
    }

    private static function learnerFirstName(?string $childName): string
    {
        $first = trim((string) \Illuminate\Support\Str::before((string) $childName, ' '));

        return $first !== '' ? $first : 'the learner';
    }

    private static function candidateStudents(ParentLinkRequest $request): Collection
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($request->candidate_student_ids ?? [])))));
        if ($ids === [] && $request->suggested_student_id) {
            $ids = [(int) $request->suggested_student_id];
        }
        if ($ids === []) {
            return collect();
        }

        return User::query()
            ->whereIn('id', $ids)
            ->where('school_id', $request->school_id)
            ->with(['studentAcademicLatest.standardLink.section'])
            ->get();
    }

    /** The WhatsApp rejection message the parent receives, for the preview. */
    public static function declinePreview(ParentLinkRequest $request, ?string $reason): string
    {
        return app(ParentLinkRequestService::class)->rejectedStatusMessage($request, $reason);
    }

    private static function dateRange($from, $to): string
    {
        if (! $from) {
            return 'Dates not given';
        }
        $fromF = $from->format('j F');
        if (! $to || $from->isSameDay($to)) {
            return $fromF;
        }
        $toF = $from->isSameMonth($to) ? $to->format('j') : $to->format('j F');

        return "{$fromF} – {$toF}";
    }
}
