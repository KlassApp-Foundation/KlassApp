<?php

namespace App\Services\MarksRelease;

use App\Helpers\SiteHelper;
use App\Jobs\SendMarksReleaseMessage;
use App\Models\Academics\Exam;
use App\Models\Academics\ExamMarksSubmission;
use App\Models\Academics\Marks;
use App\Models\AcademicTerm;
use App\Models\MarksRelease;
use App\Models\School;
use App\Models\Section;
use App\Models\StandardLink;
use App\Models\StudentParentLink;
use App\Models\StudentAcademic;
use App\Models\Subject;
use App\Models\User;
use App\Models\WhatsAppUser;
use App\Services\Demo\DemoBindReplies;
use App\Services\Demo\DemoFollowAlong;
use App\Services\Demo\LatestExamMarks;
use App\Services\Results\DisplayedGrade;
use App\Services\Results\ResultCell;
use App\Services\Results\ResultsPolicy;
use App\Services\Results\ResultSheet;
use App\Services\Results\ResultsQuery;
use App\Services\Results\ResultsService;
use App\Services\DemoSchoolCommsGuard;
use App\Services\WhatsApp\TemplateGate;
use App\Services\WhatsAppBusinessService;
use App\Support\DemoStudentCode;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Release an exam's marks to parents on WhatsApp (Task 9 Tier 2).
 *
 * Who may release: a school admin (any class, or the whole school) always, and
 * a class teacher for their own class — every stream of it when they are its
 * class head — unless the school has turned teachers_may_release_marks off.
 * Nobody else. links() is the one list both rules read.
 *
 * Who gets a message: in a demo school, numbers with an active demo binding
 * (BIND, inside the TTL) to a student in scope. In a real school, an approved,
 * opted-in parent of a student in scope, and only as the results_released
 * template. A pilot list replaces that class: only the chosen learners and
 * parents are considered, and the rest of the class is not messaged.
 * template, and only when realSendBlocker() allows it. After that,
 * WHATSAPP_DEMO_ONLY_RECIPIENTS still stops a real school: while it is on,
 * the release sends nothing. An older sitting
 * messages the students who have marks for that exam, not the current class.
 * Every other recipient is skipped with a reason, and nothing at all is sent
 * when WHATSAPP_REPLIES_ENABLED is false. A release runs once: it is claimed
 * (scheduled → sending) in one UPDATE, and a number never gets the same
 * student's marks for the same exam twice, even across releases.
 *
 * Sending is queued: run() decides who gets a message, records each one as
 * "queued" in the release result, and dispatches one SendMarksReleaseMessage
 * job per number. deliverOne() (the job) sends it and moves the entry to
 * sent, skipped, retrying or failed. A new release for the same exam skips
 * numbers already sent or still queued, so it re-sends only to failed ones.
 */
final class MarksReleaseService
{
    public const USERGROUP_SCHOOL_ADMIN = 3;

    public const USERGROUP_HEAD_TEACHER = 4;

    public const USERGROUP_TEACHER = 5;

    /** @var array<int, true> release ids whose demo webhook was already posted */
    private array $demoWebhookRecorded = [];

    public function __construct(private readonly WhatsAppBusinessService $whatsApp) {}

    // ── Permissions ──────────────────────────────────────────────

    public function canRelease(?User $user): bool
    {
        return $user !== null && $this->links($user)->isNotEmpty();
    }

    /**
     * A school admin or a head teacher who belongs to a school.
     * The class list is still limited to that school. A site admin is not included.
     */
    public function isSchoolAdmin(User $user): bool
    {
        return in_array((int) $user->usergroup_id, [self::USERGROUP_SCHOOL_ADMIN, self::USERGROUP_HEAD_TEACHER], true)
            && $user->school_id !== null;
    }

    /**
     * The classes (class + stream, current academic year) this user may release.
     *
     * @return Collection<int, StandardLink>
     */
    public function links(User $user): Collection
    {
        if (! $user->school_id) {
            return collect();
        }

        $query = StandardLink::query()
            ->with('section')
            ->where('standards_link.school_id', $user->school_id)
            ->whereIn('standards_link.academic_year_id', $this->currentYearIds((int) $user->school_id));

        if ($this->isSchoolAdmin($user)) {
            return \App\Support\ClassListOrder::orderLinks($query)->get();
        }

        if ((int) $user->usergroup_id === self::USERGROUP_TEACHER) {
            // On unless the school turned it off: a class teacher could always
            // release their own stream's marks, and that must not change for a
            // school that never touched the switch.
            if (! SiteHelper::teachersMayReleaseMarks((int) $user->school_id)) {
                return collect();
            }

            // A stream teacher releases only the stream that names them.
            // A class head (sections.class_teacher_id) releases every stream
            // of that class. Teaching one stream does not make someone the head.
            $headedSections = Section::query()
                ->where('school_id', $user->school_id)
                ->where('class_teacher_id', $user->id)
                ->pluck('id');

            // Qualified with standards_link.: ClassListOrder::orderLinks() joins
            // sections and standards, and sections has its own class_teacher_id,
            // so a bare column name is ambiguous there.
            return \App\Support\ClassListOrder::orderLinks(
                $query->where(function ($rows) use ($user, $headedSections) {
                    $rows->where('standards_link.class_teacher_id', $user->id);
                    if ($headedSections->isNotEmpty()) {
                        $rows->orWhereIn('standards_link.section_id', $headedSections);
                    }
                })
            )->get();
        }

        return collect();
    }

    /**
     * Exams with marks in the user's classes: one entry per exam type and
     * term, keyed by an anchor exam id (the lowest id of that exam).
     *
     * @return Collection<int, array{id:int, label:string, link_ids:array<int,int>}>
     */
    public function exams(User $user): Collection
    {
        $links = $this->links($user);
        if ($links->isEmpty()) {
            return collect();
        }

        $sectionLinks = $links->groupBy('section_id');
        $exams = Exam::query()
            ->with(['examType', 'academicTerm'])
            ->where('school_id', $user->school_id)
            ->whereIn('section_id', $sectionLinks->keys())
            ->whereNull('deleted_at')
            ->whereHas('marks')
            ->orderBy('id')
            ->get();

        return $exams
            ->groupBy(fn (Exam $exam) => $exam->exam_type_id . '|' . $exam->academic_term_id)
            ->map(function (Collection $group) use ($sectionLinks) {
                $anchor = $group->first();

                return [
                    'id' => (int) $anchor->id,
                    'label' => $this->examLabel($anchor),
                    'link_ids' => $group->pluck('section_id')->unique()
                        ->flatMap(fn ($sectionId) => $sectionLinks->get($sectionId, collect())->pluck('id'))
                        ->map(fn ($id) => (int) $id)->values()->all(),
                    'scheduled_at' => $group->max('scheduled_at'),
                ];
            })
            ->sortByDesc('scheduled_at')
            ->values();
    }

    public function examLabel(Exam $exam): string
    {
        $type = (string) ($exam->examType?->name ?? 'Exam');
        $term = (string) ($exam->academicTerm?->name ?? '');

        return trim($type . ($term !== '' ? ' · ' . $term : ''));
    }

    // ── Create ───────────────────────────────────────────────────

    /**
     * @param  string|null  $localWhen  "Y-m-d\TH:i" in $timezone, or null for now
     * @param  list<array{student_id:int, parent_id:int|null}>|null  $pilotRecipients  null messages the class; a list messages only those people
     */
    public function create(User $user, int $examId, ?int $standardLinkId, ?string $localWhen, ?string $timezone, bool $confirmPast = false, bool $whatsappSend = false, ?string $releaseReason = null, ?array $pilotRecipients = null): MarksRelease
    {
        [$anchor, $link] = $this->authorise($user, $examId, $standardLinkId);
        $this->requireApproval($user, $anchor, $link);
        $this->requirePastConfirmation($anchor, $confirmPast);
        $timezone = $this->timezone($timezone);
        $when = $this->scheduledAt($localWhen, $timezone);

        $release = MarksRelease::create([
            'school_id' => $user->school_id,
            'exam_id' => $anchor->id,
            'scope' => $link ? 'class' : 'school',
            'standard_link_id' => $link?->id,
            'scheduled_at' => $when,
            'status' => MarksRelease::STATUS_SCHEDULED,
            'created_by' => $user->id,
            'timezone' => $timezone,
            'whatsapp_send' => $whatsappSend,
            'release_reason' => $releaseReason,
            'pilot_recipients' => $this->storePilot($pilotRecipients),
        ]);

        $properties = [
            'exam_id' => $anchor->id,
            'scope' => $release->scope,
            'standard_link_id' => $release->standard_link_id,
            'scheduled_at_utc' => $release->scheduled_at->format('Y-m-d H:i:s'),
            'timezone' => $timezone,
            'whatsapp_send' => $whatsappSend,
        ];

        activity('marks_release')->performedOn($release)->causedBy($user)
            ->withProperties($properties)
            ->log($localWhen === null || $localWhen === '' ? 'Marks release created (now)' : 'Marks release scheduled');

        return $release;
    }

    // ── Scheduled releases: cancel or change ─────────────────────

    /**
     * Cancel a release that is still waiting for its time. Cancelling frees the sitting's marks
     * (SittingReleaseLock holds them only while a release is scheduled, sending or released).
     */
    public function cancelSchedule(User $user, int $releaseId): MarksRelease
    {
        $release = $this->scheduledReleaseFor($user, $releaseId);

        $changed = MarksRelease::query()
            ->whereKey($release->id)
            ->where('status', MarksRelease::STATUS_SCHEDULED)
            ->update(['status' => MarksRelease::STATUS_CANCELLED, 'updated_at' => now()]);
        if ($changed !== 1) {
            throw ValidationException::withMessages(['release' => 'This release has already started, so it cannot be cancelled.']);
        }

        $release->refresh();
        activity('marks_release')->performedOn($release)->causedBy($user)
            ->withProperties(['scheduled_at_utc' => $release->scheduled_at?->format('Y-m-d H:i:s')])
            ->log('Marks release schedule cancelled');

        return $release;
    }

    /**
     * Move a scheduled release to a new time, or to now (an empty time). The marks stay locked.
     *
     * @param  string|null  $localWhen  "Y-m-d\TH:i" in the release's timezone, or null for now
     */
    public function changeSchedule(User $user, int $releaseId, ?string $localWhen): MarksRelease
    {
        $release = $this->scheduledReleaseFor($user, $releaseId);
        $timezone = $this->timezone($release->timezone);
        $when = $this->scheduledAt($localWhen, $timezone);
        $before = $release->scheduled_at?->format('Y-m-d H:i:s');

        $changed = MarksRelease::query()
            ->whereKey($release->id)
            ->where('status', MarksRelease::STATUS_SCHEDULED)
            ->update(['scheduled_at' => $when->format('Y-m-d H:i:s'), 'updated_at' => now()]);
        if ($changed !== 1) {
            throw ValidationException::withMessages(['release' => 'This release has already started, so its time cannot be changed.']);
        }

        $release->refresh();
        activity('marks_release')->performedOn($release)->causedBy($user)
            ->withProperties(['from_utc' => $before, 'to_utc' => $when->format('Y-m-d H:i:s'), 'timezone' => $timezone])
            ->log('Marks release schedule changed');

        return $release;
    }

    /** A scheduled release this user may manage: an admin for any of the school's, a class teacher for their class. */
    private function scheduledReleaseFor(User $user, int $releaseId): MarksRelease
    {
        $release = MarksRelease::query()->where('school_id', $user->school_id)->find($releaseId);
        if ($release === null) {
            throw new HttpException(404);
        }
        if (! $this->isSchoolAdmin($user)) {
            $mine = $release->standard_link_id !== null
                && $this->links($user)->contains(fn ($link) => (int) $link->id === (int) $release->standard_link_id);
            if (! $mine) {
                throw new HttpException(403, 'You can change releases only for your own class.');
            }
        }
        if ($release->status !== MarksRelease::STATUS_SCHEDULED) {
            throw ValidationException::withMessages(['release' => 'Only a scheduled release can be cancelled or changed.']);
        }

        return $release;
    }

    /**
     * Approval state for each subject in the release. A missing row is
     * "not_submitted". School scope is every class this user may release.
     *
     * @return array<int, array{subject_id:int, name:string, class_name:string, state:string, label:string}>
     */
    public function subjectApprovals(User $user, int $examId, ?int $standardLinkId): array
    {
        [$anchor, $link] = $this->authorise($user, $examId, $standardLinkId);

        return $this->approvalRows($user, $anchor, $link);
    }

    /**
     * Who a release would tell. Display only: nothing is sent from here.
     *
     * @param  list<int>|null  $linkIds  null is every class in the sitting
     * @return array{classes: list<array{name: string, parents: int, whatsapp: int}>, parents: int, whatsapp: int}
     */
    public function audienceSummary(User $user, int $examId, ?array $linkIds): array
    {
        $schoolId = (int) $user->school_id;
        $anchor = Exam::query()->where('school_id', $schoolId)->find($examId);
        if ($anchor === null) {
            return ['classes' => [], 'parents' => 0, 'whatsapp' => 0];
        }

        $links = $linkIds === null
            ? [null]
            : StandardLink::query()->with('section')->where('school_id', $schoolId)->whereIn('id', $linkIds)->get()->all();

        $byClass = [];
        foreach ($links as $link) {
            foreach ($this->students($schoolId, $anchor, $link) as [$studentId, $classLink]) {
                $name = trim((string) (($classLink->section?->name ?? 'Class').' '.($classLink->stream ?? '')));
                $byClass[$name][(int) $studentId] = (int) $studentId;
            }
        }

        $studentIds = [];
        foreach ($byClass as $ids) {
            foreach ($ids as $id) {
                $studentIds[$id] = $id;
            }
        }

        $parentLinks = $studentIds === []
            ? collect()
            : StudentParentLink::query()
                ->where('school_id', $schoolId)
                ->where('status', 1)
                ->whereIn('student_id', array_values($studentIds))
                ->get(['student_id', 'parent_id']);

        $classes = [];
        $parentTotal = 0;
        foreach ($byClass as $name => $ids) {
            $parents = $parentLinks->whereIn('student_id', array_values($ids))->pluck('parent_id')->map(fn ($id) => (int) $id)->unique();
            $classes[] = ['name' => $name, 'parents' => $parents->count(), 'whatsapp' => $this->reachCount($schoolId, array_values($ids))];
            $parentTotal += $parents->count();
        }
        // Each number once across the whole selection, as the send counts it.
        $whatsappTotal = $this->reachCount($schoolId, array_values($studentIds));

        return ['classes' => $classes, 'parents' => $parentTotal, 'whatsapp' => $whatsappTotal];
    }

    /**
     * The people a pilot release may message.
     * "class" is the existing release and returns null.
     * "chosen" returns the ticked learners and parents. An empty list is not the class.
     *
     * A learner id messages every linked parent of that learner.
     * A "student:parent" token messages that parent. "student:0" is the learner.
     *
     * @param  array<int, mixed>  $learners
     * @param  array<int, mixed>  $parents
     * @return list<array{student_id:int, parent_id:int|null}>|null
     */
    public function chosenRecipients(string $mode, array $learners, array $parents): ?array
    {
        if ($mode !== 'chosen') {
            return null;
        }

        $rows = [];
        foreach ($learners as $id) {
            $rows[] = ['student_id' => (int) $id, 'parent_id' => null];
        }
        foreach ($parents as $token) {
            if (! preg_match('/^(\d+):(\d+)$/', trim((string) $token), $match)) {
                continue;
            }
            $parentId = (int) $match[2];
            $rows[] = [
                'student_id' => (int) $match[1],
                'parent_id' => $parentId === 0 ? null : $parentId,
            ];
        }

        return $this->storePilot($rows) ?? [];
    }

    /**
     * Learners in this release, with each linked parent, for the pilot checklist.
     * Nothing is sent from here.
     *
     * @param  list<int>|null  $linkIds
     * @return list<array{student_id:int, name:string, parents:list<array{id:int, name:string, number:string}>}>
     */
    public function pilotChoices(User $user, int $examId, ?array $linkIds): array
    {
        $schoolId = (int) $user->school_id;
        $anchor = Exam::query()->where('school_id', $schoolId)->find($examId);
        if ($anchor === null) {
            return [];
        }

        $links = $linkIds === null
            ? [null]
            : StandardLink::query()->with('section')->where('school_id', $schoolId)->whereIn('id', $linkIds)->get()->all();

        $roster = [];
        foreach ($links as $link) {
            foreach ($this->students($schoolId, $anchor, $link) as [$studentId, $classLink]) {
                $roster[$studentId] = $classLink;
            }
        }
        if ($roster === []) {
            return [];
        }

        $studentIds = array_keys($roster);
        $students = User::query()
            ->where('school_id', $schoolId)
            ->whereIn('id', $studentIds)
            ->get(['id', 'name'])
            ->keyBy(fn (User $row) => (int) $row->id);
        $parentLinks = StudentParentLink::query()
            ->where('school_id', $schoolId)
            ->where('status', 1)
            ->whereIn('student_id', $studentIds)
            ->orderBy('id')
            ->get(['student_id', 'parent_id']);
        $parentIds = $parentLinks->pluck('parent_id')->map(fn ($id) => (int) $id)->unique()->all();
        $parents = $parentIds === []
            ? collect()
            : User::query()->where('school_id', $schoolId)->whereIn('id', $parentIds)->get(['id', 'name'])->keyBy(fn (User $row) => (int) $row->id);
        $isDemo = $this->isDemoSchool($schoolId);

        $choices = [];
        foreach ($roster as $studentId => $classLink) {
            $learner = $students->get((int) $studentId);
            $rows = [];
            // The number shown is the one the release would message, by the same rule as the send.
            [$eligible] = $this->recipients($schoolId, (int) $studentId, $isDemo);
            $reachable = $eligible->keyBy(fn (WhatsAppUser $row) => (int) $row->user_id);
            foreach ($parentLinks->where('student_id', (int) $studentId) as $parentLink) {
                $parent = $parents->get((int) $parentLink->parent_id);
                $number = trim((string) ($reachable->get((int) $parentLink->parent_id)?->phone ?? ''));
                $rows[] = [
                    'id' => (int) $parentLink->parent_id,
                    'name' => trim((string) ($parent->name ?? 'Parent')),
                    'number' => $number === '' ? 'not on WhatsApp' : $this->mask($number),
                ];
            }
            $choices[] = [
                'student_id' => (int) $studentId,
                'name' => trim((string) ($learner->name ?? 'Learner')),
                'parents' => $rows,
            ];
        }

        return $choices;
    }

    /**
     * Exactly who a pilot would tell, and the message, before anything is sent.
     *
     * @param  list<array{student_id:int, parent_id:int|null}>  $pilot
     * @return list<array{learner:string, parent:string, number:string, message:string, told:bool, reason:?string}>
     */
    public function pilotPreview(User $user, int $examId, ?int $standardLinkId, array $pilot, bool $whatsappSend): array
    {
        [$anchor, $link] = $this->authorise($user, $examId, $standardLinkId);
        $schoolId = (int) $user->school_id;
        $school = School::query()->find($schoolId);
        $isDemo = (int) ($school?->is_demo ?? 0) === 1;
        $probe = new MarksRelease(['whatsapp_send' => $whatsappSend, 'school_id' => $schoolId]);
        $blocker = $this->sendBlocker($probe, $isDemo);
        $roster = $this->roster($schoolId, $anchor, $link);
        $lines = [];

        foreach ($this->storePilot($pilot) ?? [] as $entry) {
            $studentId = $entry['student_id'];
            $classLink = $roster[$studentId] ?? null;
            $student = User::query()->where('school_id', $schoolId)->whereKey($studentId)->first();
            $learner = trim((string) ($student?->name ?? 'Learner'));
            foreach ($this->chosenPeople($schoolId, $studentId, $entry['parent_id'], $isDemo, $classLink) as $person) {
                $text = $classLink !== null
                    ? $this->outboundText($school, $anchor, $student, $person, $isDemo, $classLink)
                    : '';
                $reason = $person['reason'];
                if ($reason === null && $text === '') {
                    $reason = 'No marks for this exam';
                }
                if ($reason === null) {
                    $reason = $blocker;
                }
                $lines[] = [
                    'learner' => $learner,
                    'parent' => $person['parent_name'],
                    'number' => $person['masked'] ?? 'no number',
                    'message' => $text,
                    'told' => $reason === null,
                    'reason' => $reason,
                ];
            }
        }

        return $lines;
    }

    /**
     * Refuse the release until every subject in scope is approved. There is no
     * override: a school admin and a class teacher meet the same rule. The
     * message names every subject that is not approved yet.
     */
    public function requireApproval(User $user, Exam $anchor, ?StandardLink $link): void
    {
        $blocked = array_values(array_filter(
            $this->approvalRows($user, $anchor, $link),
            fn (array $row) => $row['state'] !== 'approved',
        ));
        if ($blocked === []) {
            return;
        }

        $names = implode(', ', array_map(fn (array $row) => $row['name'].($row['class_name'] !== '' ? ' ('.$row['class_name'].')' : ''), $blocked));

        throw ValidationException::withMessages([
            'approval' => 'These subjects are not approved: '.$names.'.',
        ]);
    }

    /**
     * @return array<int, array{subject_id:int, name:string, class_name:string, state:string, label:string}>
     */
    private function approvalRows(User $user, Exam $anchor, ?StandardLink $link): array
    {
        $sectionIds = $link
            ? $this->sectionsInClass((int) $user->school_id, (int) $link->section_id)
            : Exam::query()
                ->where('school_id', $user->school_id)
                ->where('exam_type_id', $anchor->exam_type_id)
                ->where('academic_term_id', $anchor->academic_term_id)
                ->where('academic_year_id', $anchor->academic_year_id)
                ->whereNull('deleted_at')
                ->pluck('section_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

        $exams = Exam::query()
            ->with('subject')
            ->where('school_id', $user->school_id)
            ->where('exam_type_id', $anchor->exam_type_id)
            ->where('academic_term_id', $anchor->academic_term_id)
            ->where('academic_year_id', $anchor->academic_year_id)
            ->whereIn('section_id', $sectionIds === [] ? [-1] : $sectionIds)
            ->whereNull('deleted_at')
            ->whereNotNull('subject_id')
            ->orderBy('section_id')
            ->orderBy('subject_id')
            ->get();

        $classNames = Section::query()->whereIn('id', $exams->pluck('section_id')->unique())->pluck('name', 'id');
        $submissions = ExamMarksSubmission::query()
            ->where('school_id', $user->school_id)
            ->whereIn('exam_id', $exams->pluck('id'))
            ->get()
            ->keyBy(fn (ExamMarksSubmission $row) => $row->exam_id.'|'.$row->class_id.'|'.$row->subject_id);

        $labels = [
            'approved' => 'Approved',
            'pending' => 'Pending',
            'rejected' => 'Rejected',
            'not_submitted' => 'Not submitted',
        ];

        $rows = [];
        foreach ($exams as $exam) {
            $submission = $submissions->get($exam->id.'|'.$exam->section_id.'|'.$exam->subject_id);
            $state = 'not_submitted';
            if ($submission) {
                $state = match ($submission->approval_status) {
                    'approved' => 'approved',
                    'rejected' => 'rejected',
                    default => 'pending',
                };
            }
            $rows[] = [
                'subject_id' => (int) $exam->subject_id,
                'name' => (string) ($exam->subject?->name ?? 'Subject'),
                'class_name' => (string) ($classNames[$exam->section_id] ?? ''),
                'state' => $state,
                'label' => $labels[$state],
            ];
        }

        return $rows;
    }

    /**
     * @return array{0: Exam, 1: StandardLink|null}
     */
    public function authorise(User $user, int $examId, ?int $standardLinkId): array
    {
        $anchor = Exam::query()->where('school_id', $user->school_id)->find($examId);
        if ($anchor === null) {
            throw new HttpException(404);
        }
        // The picker lists one id per sitting. A past sitting whose class is
        // gone this year is not in that list, and a whole-school release of it
        // is still the students who sat.
        $listed = $this->exams($user)->firstWhere('id', $examId);

        if ($standardLinkId === null) {
            if (! $this->isSchoolAdmin($user)) {
                throw new HttpException(403, 'Only a school admin can release marks for every class.');
            }
            if ($listed === null && ! $this->isPastSitting($anchor)) {
                throw new HttpException(404);
            }

            return [$anchor, null];
        }

        if ($listed === null) {
            throw new HttpException(404);
        }

        $link = $this->links($user)->firstWhere('id', $standardLinkId);
        if (! $link) {
            throw new HttpException(403, 'You can release marks only for your own class.');
        }
        if (! in_array((int) $link->id, $listed['link_ids'], true)) {
            throw ValidationException::withMessages(['standard_link_id' => 'This class has no marks for that exam.']);
        }

        // The picker lists one exam per sitting, which can belong to another class. A class
        // release is stored on an exam of its own class in the same sitting, so readers that
        // follow the anchor's class find this class.
        if ((int) $anchor->section_id !== (int) $link->section_id) {
            $own = Exam::query()
                ->where('school_id', $user->school_id)
                ->where('exam_type_id', $anchor->exam_type_id)
                ->where('academic_term_id', $anchor->academic_term_id)
                ->where('section_id', $link->section_id)
                ->whereNull('deleted_at')
                ->orderBy('id')
                ->first();
            if ($own !== null) {
                $anchor = $own;
            }
        }

        return [$anchor, $link];
    }

    // ── Past sittings ────────────────────────────────────────────

    /** True when the sitting belongs to a term or year earlier than the current one. */
    public function sittingIsPast(int $schoolId, int $examId): bool
    {
        $anchor = Exam::query()->where('school_id', $schoolId)->whereKey($examId)->first();

        return $anchor !== null && $this->isPastSitting($anchor);
    }

    /**
     * A sitting is past when its academic year is not the school's current one,
     * or when the school has a current term and the sitting is in another term.
     * The current year's current term is never past, so the ordinary release
     * never asks. The test is a comparison against the school's own rows, not a
     * date comparison: a school that has not rolled its terms over keeps the
     * term it marked current.
     */
    public function isPastSitting(Exam $anchor): bool
    {
        $schoolId = (int) $anchor->school_id;
        $currentYearId = DB::table('academic_years')
            ->where('school_id', $schoolId)
            ->where('status', 1)
            ->value('id');
        if ($currentYearId !== null && (int) $anchor->academic_year_id !== (int) $currentYearId) {
            return true;
        }

        $currentTermId = AcademicTerm::query()
            ->where('school_id', $schoolId)
            ->where('status', 'current')
            ->value('id');

        return $currentTermId !== null && (int) $anchor->academic_term_id !== (int) $currentTermId;
    }

    /** Refuse a past sitting until the form says confirm_past. */
    public function requirePastConfirmation(Exam $anchor, bool $confirmed): void
    {
        if ($confirmed || ! $this->isPastSitting($anchor)) {
            return;
        }

        throw ValidationException::withMessages([
            'confirm_past' => 'This sitting is from an earlier term or year (' . $this->examLabel($anchor)
                . '). Tick the confirmation to release it anyway.',
        ]);
    }

    public function timezone(?string $timezone): string
    {
        $timezone = trim((string) $timezone);

        return in_array($timezone, timezone_identifiers_list(), true) ? $timezone : 'Africa/Kampala';
    }

    public function scheduledAt(?string $localWhen, string $timezone): CarbonImmutable
    {
        if ($localWhen === null || trim($localWhen) === '') {
            return CarbonImmutable::now('UTC');
        }

        try {
            $when = CarbonImmutable::createFromFormat('Y-m-d\TH:i', trim($localWhen), $timezone);
        } catch (\Throwable) {
            $when = false;
        }
        if (! $when) {
            throw ValidationException::withMessages(['scheduled_for' => 'Enter a date and time.']);
        }
        if ($when->lt(CarbonImmutable::now($timezone)->subMinute())) {
            throw ValidationException::withMessages(['scheduled_for' => 'Choose a time in the future, or release now.']);
        }

        return $when->setTimezone('UTC');
    }

    // ── Preview ──────────────────────────────────────────────────

    /** The message the first student in scope's parent would get. */
    public function preview(User $user, int $examId, ?int $standardLinkId): string
    {
        [$anchor, $link] = $this->authorise($user, $examId, $standardLinkId);
        $school = School::find($user->school_id);
        foreach ($this->students((int) $user->school_id, $anchor, $link) as [$studentId, $studentLink]) {
            $text = $this->message($school, $anchor, (int) $studentId, $studentLink);
            if ($text !== null) {
                return $text;
            }
        }

        return 'No marks yet for this exam in the chosen class.';
    }

    /**
     * Combined mark sheet for the release page: one row per student, grouped
     * by class then stream. Does not change the message that is sent.
     *
     * @return array{subjects: array<int, array{id:int,name:string}>, groups: array<int, array<string, mixed>>}
     */
    public function combinedSheet(User $user, int $examId, ?int $standardLinkId): array
    {
        [$anchor, $link] = $this->authorise($user, $examId, $standardLinkId);
        $schoolId = (int) $user->school_id;
        $bundles = [];
        $subjects = [];
        $groups = [];

        $grades = app(DisplayedGrade::class);
        foreach ($this->students($schoolId, $anchor, $link) as [$studentId, $classLink]) {
            $groupKey = (int) $classLink->id;
            if (! isset($bundles[$groupKey])) {
                $bundles[$groupKey] = [
                    'sheet' => $this->releaseSheet($schoolId, $anchor, $classLink),
                    'names' => [],
                    'stored' => $this->storedGrades($schoolId, $anchor, (int) $classLink->section_id),
                ];
                $names = $this->rawSubjectNames($schoolId, array_column($bundles[$groupKey]['sheet']->subjects, 'id'));
                $bundles[$groupKey]['names'] = $names;
                foreach ($names as $subjectId => $name) {
                    $key = mb_strtolower($name);
                    $subjects[$key] = ['key' => $key, 'name' => $name];
                }
            }
            if (! isset($groups[$groupKey])) {
                $groups[$groupKey] = [
                    'class_name' => trim((string) ($classLink->section?->name ?? '')),
                    'stream' => trim((string) ($classLink->stream ?? '')),
                    'students' => [],
                ];
            }
            $groups[$groupKey]['students'][] = $this->sheetRow(
                $studentId,
                $bundles[$groupKey]['sheet'],
                $bundles[$groupKey]['names'],
                $bundles[$groupKey]['stored'],
                $schoolId,
                $grades,
            );
        }

        $subjects = array_values($subjects);
        usort($subjects, function (array $a, array $b) {
            $order = ['mathematics', 'math', 'maths', 'science', 'english', 'social studies'];
            $ra = array_search(strtolower($a['name']), $order, true);
            $rb = array_search(strtolower($b['name']), $order, true);

            return ($ra === false ? 99 : $ra) <=> ($rb === false ? 99 : $rb) ?: strcmp($a['name'], $b['name']);
        });

        foreach ($groups as &$group) {
            usort($group['students'], fn (array $a, array $b) => strcasecmp($a['name'], $b['name']));
            $group['count'] = count($group['students']);
        }
        unset($group);

        return ['subjects' => $subjects, 'groups' => array_values($groups)];
    }

    private function releaseSheet(int $schoolId, Exam $anchor, StandardLink $classLink): ResultSheet
    {
        // Exams sit on the base class. Read that class, not whichever class in the
        // exam set happens to own the anchor row.
        $sectionId = $this->baseSectionId($schoolId, (int) $classLink->section_id);

        return app(ResultsService::class)->sheet(new ResultsQuery(
            schoolId: $schoolId,
            sectionId: $sectionId,
            academicTermId: (int) $anchor->academic_term_id,
            standardLinkId: null,
            examTypeId: (int) $anchor->exam_type_id,
        ));
    }

    /**
     * @param list<int> $subjectIds
     * @return array<int, string>
     */
    private function rawSubjectNames(int $schoolId, array $subjectIds): array
    {
        if ($subjectIds === []) {
            return [];
        }

        return Subject::query()
            ->where('school_id', $schoolId)
            ->whereIn('id', $subjectIds)
            ->get()
            ->mapWithKeys(fn (Subject $subject) => [(int) $subject->id => (string) $subject->getRawOriginal('name')])
            ->all();
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function storedGrades(int $schoolId, Exam $anchor, int $sectionId): array
    {
        $examIds = Exam::query()
            ->where('school_id', $schoolId)
            ->where('section_id', $sectionId)
            ->where('academic_term_id', $anchor->academic_term_id)
            ->where('exam_type_id', $anchor->exam_type_id)
            ->whereNull('deleted_at')
            ->pluck('id');
        $stored = [];
        if ($examIds->isEmpty()) {
            return $stored;
        }
        foreach (Marks::query()->where('school_id', $schoolId)->whereIn('exam_id', $examIds)->orderBy('id')->get(['student_id', 'subject_id', 'grade']) as $mark) {
            $stored[(int) $mark->student_id][(int) $mark->subject_id] = (string) $mark->grade;
        }

        return $stored;
    }

    /**
     * @param array<int, string> $names
     * @param array<int, array<int, string>> $stored
     */
    private function sheetRow(int $studentId, ResultSheet $sheet, array $names, array $stored, int $schoolId, DisplayedGrade $grades): array
    {
        $student = User::query()->find($studentId);
        $row = $sheet->student($studentId);
        $cells = [];
        foreach ($names as $subjectId => $name) {
            $key = mb_strtolower($name);
            $cell = $row?->cell($subjectId);
            if ($cell !== null && $cell->status === ResultCell::ABSENT) {
                $cells[$key] = ['mark' => 'ABS', 'grade' => '—'];

                continue;
            }
            if ($cell === null || $cell->status !== ResultCell::MARKED || $cell->mark === null || $row === null) {
                $cells[$key] = null;

                continue;
            }
            $value = (float) $cell->mark;
            $cells[$key] = [
                'mark' => ResultsPolicy::printWhole($value),
                'grade' => $grades->subject($schoolId, $row->standardId, $value, $stored[$studentId][$subjectId] ?? null),
            ];
        }
        $total = $row?->displayTotal;
        $average = $row?->displayAverage;

        return [
            'id' => $studentId,
            'name' => (string) ($student->name ?? 'Student'),
            'cells' => $cells,
            'total' => $total === null ? '—' : ResultsPolicy::printWhole((float) $total),
            'average' => $average === null ? '—' : ResultsPolicy::printWhole((float) $average),
            'agg'      => $row?->aggregate !== null ? (string) $row->aggregate : '—',
            'division' => $row?->division ?? '—',
            'sort_total' => $total ?? -1,
            'sort_average' => $average ?? -1,
        ];
    }

    // ── Run ──────────────────────────────────────────────────────

    /** Run every scheduled release that is due. Returns how many ran. */
    public function runDue(): int
    {
        $ran = 0;
        $due = MarksRelease::query()
            ->where('status', MarksRelease::STATUS_SCHEDULED)
            ->where('scheduled_at', '<=', CarbonImmutable::now('UTC')->format('Y-m-d H:i:s'))
            ->orderBy('scheduled_at')
            ->orderBy('id')
            ->pluck('id');

        foreach ($due as $id) {
            $ran += $this->run((int) $id) ? 1 : 0;
        }

        return $ran;
    }

    /**
     * Run one release if it is due and not yet claimed. False when it was not ours to run.
     *
     * A failed release saved and sent nothing, so the same row can be run again
     * without a reason. The scheduler still picks up only scheduled rows.
     */
    public function run(int $releaseId): bool
    {
        $claimed = MarksRelease::query()
            ->whereKey($releaseId)
            ->whereIn('status', [MarksRelease::STATUS_SCHEDULED, MarksRelease::STATUS_FAILED])
            ->where('scheduled_at', '<=', CarbonImmutable::now('UTC')->format('Y-m-d H:i:s'))
            ->update(['status' => MarksRelease::STATUS_SENDING, 'updated_at' => now()]);
        if ($claimed !== 1) {
            return false;
        }

        $release = MarksRelease::with(['school', 'exam', 'standardLink'])->findOrFail($releaseId);
        [$result, $jobs, $webhookCounts] = $this->deliver($release);

        // The release row and every snapshot are one unit: all saved or none.
        // A release that cannot write its records did not happen. The demo
        // webhook is registered only after the snapshots are written, and
        // DB::afterCommit drops it if this transaction rolls back.
        try {
            DB::transaction(function () use ($release, $result, $webhookCounts): void {
                $release->forceFill([
                    'status' => MarksRelease::STATUS_RELEASED,
                    'released_at' => CarbonImmutable::now('UTC'),
                    'result' => $result,
                ])->save();

                // The type and the scoring rule in force at release time. A later
                // change on the school does not rewrite this row or the snapshots.
                app(\App\Services\Reports\ReportKindSetting::class)->freeze($release);
                app(\App\Services\Reports\ReportScoring::class)->freeze($release);
                app(\App\Services\Reports\ProgressiveRulesStamp::class)->freeze($release);

                app(\App\Services\Records\SnapshotService::class)->capture($release, $release->release_reason);

                if ($webhookCounts !== null) {
                    DB::afterCommit(function () use ($release, $webhookCounts): void {
                        self::queueDemoWebhook((int) $release->id, $webhookCounts);
                    });
                }
            });
        } catch (\Throwable $e) {
            Log::error('Release failed: ' . $e->getMessage(), ['release_id' => $releaseId]);
            $release->forceFill(['status' => MarksRelease::STATUS_FAILED])->save();

            return false;
        }

        activity('marks_release')->performedOn($release)->causedBy($release->creator)
            ->withProperties(['queued' => $result['queued'], 'skipped' => $result['skipped'], 'reasons' => $result['reasons']])
            ->log('Marks released');

        // Dispatched only after the result (with every "queued" entry) is saved.
        foreach ($jobs as $job) {
            try {
                dispatch($job);
            } catch (\Throwable $e) {
                // Only reached on the sync queue driver: the job already marked
                // its entry (retrying/failed); the release itself carries on.
                Log::warning('Marks release message failed inline', ['release_id' => $releaseId, 'error' => $e->getMessage()]);
            }
        }

        return true;
    }

    /** How many messages a release queued (sent, still queued or failed). */
    public function queuedCount(MarksRelease $release): int
    {
        return count(array_filter($release->result['messages'] ?? [], fn ($m) => isset($m['key'])));
    }

    /**
     * The queued job: send one parent's message, at most once per release.
     */
    public function deliverOne(int $releaseId, int $bindingId, int $studentId, int $standardLinkId, string $key, int $attempt, int $maxTries): void
    {
        $release = MarksRelease::with(['school', 'exam'])->find($releaseId);
        $entry = $release ? $this->entry($release, $key) : null;
        if ($entry === null || in_array($entry['status'], ['sent', 'skipped', 'failed'], true)) {
            return; // already done (a retry or a duplicate job): never send twice
        }

        $skip = fn (string $reason) => $this->updateEntry($releaseId, $key, fn (array $e) => ['status' => 'skipped', 'reason' => $reason] + $e);

        if (! (bool) config('services.whatsapp.replies_enabled')) {
            $skip('WhatsApp messages are switched off');

            return;
        }
        if ((int) ($release->school?->is_demo ?? 0) !== 1) {
            // The same gates as the queue pass, re-read now: the switch can be
            // turned off, or the template un-approved, between queueing and sending.
            if (($blocked = $this->realSendBlocker($release)) !== null) {
                $skip($blocked);

                return;
            }
            // The demo-only guard is the outer fallback for a real number.
            if ((bool) config('services.whatsapp.demo_only_recipients')) {
                $skip('Not a demo school: release messages are sent only in the demo for now');

                return;
            }
            $binding = $this->parentRecipientById((int) $release->school_id, $studentId, $bindingId);
            if (! $binding || $this->dedupeKey((string) $binding->phone, $studentId) !== $key) {
                $skip('The parent link was not approved, or the parent opted out, before the message went out');

                return;
            }
        } else {
            $binding = $this->activeBindings((int) $release->school_id, $studentId)->firstWhere('id', $bindingId);
            if (! $binding || $this->dedupeKey((string) $binding->phone, $studentId) !== $key) {
                $skip('The number stopped following this student before the message went out');

                return;
            }
        }
        if (is_array($release->pilot_recipients) && ! $this->pilotIncludes($release->pilot_recipients, $studentId, (int) ($binding->user_id ?? 0))) {
            $skip('This person was not on the chosen list');

            return;
        }
        if (isset($this->alreadySent($release, ['sent'])[$key])) {
            $skip('Already sent to this number');

            return;
        }
        $link = StandardLink::query()->with('section')->where('school_id', $release->school_id)->find($standardLinkId);
        $text = $link ? $this->message($release->school, $release->exam, $studentId, $link) : null;
        if ($text === null) {
            $skip('No marks for this exam');

            return;
        }

        try {
            $response = DemoSchoolCommsGuard::duringBoundDemoRelease(
                (string) $binding->phone,
                fn () => (int) ($release->school?->is_demo ?? 0) === 1
                    ? $this->whatsApp->sendText((string) $binding->phone, $text, 'marks_release', $binding->user_id ? (int) $binding->user_id : null)
                    : $this->whatsApp->sendTemplate(
                        (string) $binding->phone,
                        TemplateGate::RESULTS_RELEASED,
                        $this->resultsReleasedVariables($release, $binding, $studentId),
                        null,
                        'marks_release',
                    ),
            );
        } catch (\Throwable $e) {
            $response = ['success' => false, 'error' => $e->getMessage()];
        }

        if (($response['success'] ?? false) === true) {
            $this->updateEntry($releaseId, $key, fn (array $e) => ['status' => 'sent', 'reason' => null, 'attempts' => $attempt, 'sent_at' => CarbonImmutable::now('UTC')->format('Y-m-d H:i:s')] + $e);

            return;
        }

        $error = (string) ($response['message'] ?? $response['error'] ?? 'unknown error');
        if (($response['blocked'] ?? false) === true) {
            // Refused by a guard (demo-only recipients, kill switch): retrying cannot help.
            $skip('Not delivered: ' . $error);

            return;
        }

        $this->updateEntry($releaseId, $key, fn (array $e) => ['status' => 'retrying', 'reason' => 'Try ' . $attempt . ' of ' . $maxTries . ' failed: ' . $error, 'attempts' => $attempt] + $e);

        throw new \RuntimeException('Marks release message not delivered (try ' . $attempt . ' of ' . $maxTries . '): ' . $error);
    }

    /** After the last try (or a timeout): the entry shows Failed with the error. */
    /**
     * "Try again" for one failed message: the same number, the same message, sent once more through the
     * same checks as the first send (still linked, still opted in, WhatsApp still on). Nothing else in the
     * release changes.
     */
    public function retryMessage(User $user, int $releaseId, string $key): void
    {
        $release = MarksRelease::query()->where('school_id', (int) $user->school_id)->find($releaseId);
        if ($release === null) {
            throw new HttpException(404);
        }
        if (! $this->isSchoolAdmin($user)) {
            $mine = $release->standard_link_id !== null
                && $this->links($user)->contains(fn ($link) => (int) $link->id === (int) $release->standard_link_id);
            if (! $mine) {
                throw new HttpException(403, 'You can try again only for your own class.');
            }
        }
        $entry = $this->entry($release, $key);
        if ($entry === null || ($entry['status'] ?? '') !== 'failed' || ! isset($entry['send']['binding'])) {
            throw ValidationException::withMessages(['release' => 'Only a failed message can be tried again.']);
        }

        $this->updateEntry($releaseId, $key, fn (array $e) => ['status' => 'queued', 'reason' => null, 'attempts' => 0] + $e);
        dispatch(new SendMarksReleaseMessage($releaseId, (int) $entry['send']['binding'], (int) $entry['send']['student'], (int) $entry['send']['link'], $key));
        activity('marks_release')->performedOn($release)->causedBy($user)->withProperties(['key' => $key])->log('marks_release_message_retried');
    }

    public function markFailed(int $releaseId, string $key, string $error): void
    {
        $this->updateEntry($releaseId, $key, function (array $e) use ($error) {
            if ($e['status'] === 'sent' || $e['status'] === 'skipped') {
                return $e;
            }
            $last = str_starts_with((string) ($e['reason'] ?? ''), 'Try ') ? (string) $e['reason'] : $error;

            return ['status' => 'failed', 'reason' => 'Not delivered: ' . preg_replace('/^Try \d+ of \d+ failed: /', '', $last)] + $e;
        });
    }

    /** @return array<string, mixed>|null */
    private function entry(MarksRelease $release, string $key): ?array
    {
        foreach (($release->result['messages'] ?? []) as $m) {
            if (($m['key'] ?? null) === $key) {
                return $m;
            }
        }

        return null;
    }

    /** Change one entry under a row lock and recount the totals. */
    private function updateEntry(int $releaseId, string $key, callable $change): void
    {
        DB::transaction(function () use ($releaseId, $key, $change) {
            $release = MarksRelease::query()->lockForUpdate()->find($releaseId);
            if (! $release) {
                return;
            }
            $result = $release->result ?? [];
            foreach (($result['messages'] ?? []) as $i => $m) {
                if (($m['key'] ?? null) === $key) {
                    $result['messages'][$i] = $change($m);
                }
            }
            $release->forceFill(['result' => $this->totals($result)])->save();
        });
    }

    /** @param array<string, mixed> $result */
    private function totals(array $result): array
    {
        $messages = $result['messages'] ?? [];
        $count = fn (array $statuses) => count(array_filter($messages, fn ($m) => in_array($m['status'], $statuses, true)));
        $reasons = [];
        foreach ($messages as $m) {
            if (in_array($m['status'], ['skipped', 'failed'], true)) {
                $reasons[$m['reason']] = ($reasons[$m['reason']] ?? 0) + 1;
            }
        }

        return array_merge($result, [
            'sent' => $count(['sent']),
            'queued' => $count(['queued', 'retrying']),
            'failed' => $count(['failed']),
            'skipped' => $count(['skipped']),
            'reasons' => $reasons,
        ]);
    }

    /**
     * Decide who gets a message. Returns the result (each recipient "queued",
     * everyone else "skipped" with a reason) and the jobs to dispatch.
     *
     * @return array{0: array<string, mixed>, 1: array<int, SendMarksReleaseMessage>, 2: array<int, array{code:string, class:string}>|null}
     */
    /**
     * @param  list<array{student_id:int, parent_id:int|null}>|null  $pilot
     * @return list<array{student_id:int, parent_id:int|null}>|null
     */
    private function storePilot(?array $pilot): ?array
    {
        if ($pilot === null) {
            return null;
        }

        $out = [];
        foreach ($pilot as $row) {
            $studentId = (int) ($row['student_id'] ?? 0);
            if ($studentId <= 0) {
                continue;
            }
            $parentId = $row['parent_id'] ?? null;
            $parentId = ($parentId === null || (int) $parentId <= 0) ? null : (int) $parentId;
            $out[$studentId.':'.($parentId ?? 0)] = [
                'student_id' => $studentId,
                'parent_id' => $parentId,
            ];
        }

        $covered = [];
        foreach ($out as $row) {
            if ($row['parent_id'] === null) {
                $covered[$row['student_id']] = true;
            }
        }
        if ($covered !== []) {
            $out = array_filter(
                $out,
                fn (array $row): bool => $row['parent_id'] === null || ! isset($covered[$row['student_id']]),
            );
        }

        return array_values($out);
    }

    /** @return array<int, StandardLink> */
    private function roster(int $schoolId, Exam $anchor, ?StandardLink $link): array
    {
        $roster = [];
        foreach ($this->students($schoolId, $anchor, $link) as [$studentId, $classLink]) {
            $roster[$studentId] = $classLink;
        }

        return $roster;
    }

    /** Why this release cannot send yet, or null when a chosen person may be queued. */
    private function sendBlocker(MarksRelease $release, bool $isDemo): ?string
    {
        if (! (bool) config('services.whatsapp.replies_enabled')) {
            return 'WhatsApp messages are switched off';
        }
        if ($isDemo) {
            return null;
        }
        if (($blocked = $this->realSendBlocker($release)) !== null) {
            return $blocked;
        }
        if ((bool) config('services.whatsapp.demo_only_recipients')) {
            return 'Not a demo school: release messages are sent only in the demo for now';
        }

        return null;
    }

    /**
     * One chosen learner, expanded to the parents who were asked for.
     * A null parent id is every linked parent of that learner.
     *
     * @return list<array{parent_name:string, phone:?string, masked:?string, wa_id:?int, user_id:?int, reason:?string}>
     */
    private function chosenPeople(int $schoolId, int $studentId, ?int $parentId, bool $isDemo, ?StandardLink $classLink): array
    {
        if ($classLink === null) {
            return [[
                'parent_name' => $this->parentName($schoolId, $parentId),
                'phone' => null,
                'masked' => null,
                'wa_id' => null,
                'user_id' => $parentId,
                'reason' => 'This learner is not in this class',
            ]];
        }

        if ($isDemo) {
            return $this->chosenDemoPeople($schoolId, $studentId, $parentId);
        }

        $parentIds = $parentId === null
            ? StudentParentLink::query()
                ->where('school_id', $schoolId)
                ->where('student_id', $studentId)
                ->orderBy('id')
                ->pluck('parent_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all()
            : [$parentId];

        if ($parentIds === []) {
            return [[
                'parent_name' => 'Parent',
                'phone' => null,
                'masked' => null,
                'wa_id' => null,
                'user_id' => null,
                'reason' => 'This learner has no linked parent',
            ]];
        }

        $people = [];
        foreach ($parentIds as $id) {
            $people[] = $this->chosenParent($schoolId, $studentId, (int) $id);
        }

        return $people;
    }

    /**
     * @return list<array{parent_name:string, phone:?string, masked:?string, wa_id:?int, user_id:?int, reason:?string}>
     */
    private function chosenDemoPeople(int $schoolId, int $studentId, ?int $parentId): array
    {
        if ($parentId !== null && ! $this->parentIsLinked($schoolId, $studentId, $parentId)) {
            return [[
                'parent_name' => $this->parentName($schoolId, $parentId),
                'phone' => null,
                'masked' => null,
                'wa_id' => null,
                'user_id' => $parentId,
                'reason' => 'This parent is not linked to this learner',
            ]];
        }

        $bindings = $this->activeBindings($schoolId, $studentId);
        if ($parentId !== null) {
            $bindings = $bindings->where('user_id', $parentId)->values();
        }
        if ($bindings->isEmpty()) {
            return [[
                'parent_name' => $this->parentName($schoolId, $parentId),
                'phone' => null,
                'masked' => null,
                'wa_id' => null,
                'user_id' => $parentId,
                'reason' => $parentId === null ? 'No number is following this student' : 'This parent has no number',
            ]];
        }

        $people = [];
        foreach ($bindings as $binding) {
            $phone = trim((string) $binding->phone);
            $people[] = [
                'parent_name' => $this->parentName($schoolId, (int) $binding->user_id),
                'phone' => $phone,
                'masked' => $phone === '' ? null : $this->mask($phone),
                'wa_id' => (int) $binding->id,
                'user_id' => (int) $binding->user_id,
                'reason' => null,
            ];
        }

        return $people;
    }

    /**
     * @return array{parent_name:string, phone:?string, masked:?string, wa_id:?int, user_id:?int, reason:?string}
     */
    private function chosenParent(int $schoolId, int $studentId, int $parentId): array
    {
        $name = $this->parentName($schoolId, $parentId);
        $base = [
            'parent_name' => $name,
            'phone' => null,
            'masked' => null,
            'wa_id' => null,
            'user_id' => $parentId,
            'reason' => null,
        ];
        if (! $this->parentIsLinked($schoolId, $studentId, $parentId)) {
            $base['reason'] = 'This parent is not linked to this learner';

            return $base;
        }

        $row = WhatsAppUser::query()
            ->where('school_id', $schoolId)
            ->where('user_id', $parentId)
            ->orderByDesc('id')
            ->first(['id', 'phone', 'user_id', 'opted_in']);
        $phone = trim((string) ($row->phone ?? ''));
        if ($row === null || $phone === '') {
            $base['reason'] = 'This parent has no number';

            return $base;
        }
        if (! (bool) $row->opted_in) {
            $base['masked'] = $this->mask($phone);
            $base['reason'] = 'This parent opted out of WhatsApp results';

            return $base;
        }

        $base['phone'] = $phone;
        $base['masked'] = $this->mask($phone);
        $base['wa_id'] = (int) $row->id;

        return $base;
    }

    private function parentIsLinked(int $schoolId, int $studentId, int $parentId): bool
    {
        if ($parentId <= 0) {
            return false;
        }
        $parent = User::query()
            ->where('school_id', $schoolId)
            ->whereKey($parentId)
            ->where('usergroup_id', 7)
            ->where('status', 'active')
            ->exists();
        if (! $parent) {
            return false;
        }

        return StudentParentLink::query()
            ->where('school_id', $schoolId)
            ->where('student_id', $studentId)
            ->where('parent_id', $parentId)
            ->where('status', 1)
            ->exists();
    }

    private function parentName(int $schoolId, ?int $parentId): string
    {
        if ($parentId === null || $parentId <= 0) {
            return 'Parent';
        }
        $name = User::query()->where('school_id', $schoolId)->whereKey($parentId)->value('name');
        $name = trim((string) $name);

        return $name !== '' ? $name : 'Parent';
    }

    /**
     * @param  array{parent_name:string, phone:?string, masked:?string, wa_id:?int, user_id:?int, reason:?string}  $person
     */
    private function outboundText(?School $school, Exam $anchor, ?User $student, array $person, bool $isDemo, StandardLink $link): string
    {
        if ($isDemo) {
            return (string) ($this->message($school, $anchor, (int) ($student->id ?? 0), $link) ?? '');
        }

        $parent = new WhatsAppUser;
        $parent->user_id = $person['user_id'];
        $release = new MarksRelease;
        $release->school_id = (int) $anchor->school_id;
        $release->setRelation('school', $school);
        $release->setRelation('exam', $anchor);
        $variables = $this->resultsReleasedVariables($release, $parent, (int) ($student->id ?? 0));

        return 'Hello '.$variables[0].', '.$variables[1].' has released the '.$variables[3].' results for '.$variables[2].'. Tap See results or reply GRADES to view them here.';
    }

    /**
     * @param  list<array{student_id:int, parent_id:int|null}>  $pilot
     */
    private function pilotIncludes(array $pilot, int $studentId, int $parentUserId): bool
    {
        foreach ($this->storePilot($pilot) ?? [] as $row) {
            if ($row['student_id'] !== $studentId) {
                continue;
            }
            if ($row['parent_id'] === null || $row['parent_id'] === $parentUserId) {
                return true;
            }
        }

        return false;
    }

    private function deliver(MarksRelease $release): array
    {
        if (is_array($release->pilot_recipients)) {
            return $this->deliverChosen($release);
        }

        $school = $release->school;
        $anchor = $release->exam;
        $messages = [];
        $repliesOn = (bool) config('services.whatsapp.replies_enabled');
        $isDemo = (int) ($school?->is_demo ?? 0) === 1;
        $demoOnly = (bool) config('services.whatsapp.demo_only_recipients');
        $alreadySent = $this->alreadySent($release, ['sent', 'queued', 'retrying']);
        $released = [];
        $jobs = [];

        foreach ($this->students((int) $release->school_id, $anchor, $release->standardLink) as [$studentId, $link]) {
            $code = $this->studentCode((int) $release->school_id, (int) $studentId);
            $student = User::query()->where('school_id', $release->school_id)->whereKey($studentId)->first();
            $name = trim((string) ($student?->name ?? ''));
            $className = trim(($link->section?->name ?? '').' '.($link->stream ?? ''));
            $identity = [
                'student' => $code,
                'name' => $name !== '' ? $name : $code,
                'class' => $className,
            ];
            $skip = function (string $reason, ?string $to = null) use (&$messages, $identity): void {
                $messages[] = $identity + ['to' => $to, 'status' => 'skipped', 'reason' => $reason];
            };

            if (! $repliesOn) {
                $skip('WhatsApp messages are switched off');

                continue;
            }
            if (! $isDemo && ($blocked = $this->realSendBlocker($release)) !== null) {
                // The switch and the Meta template belong to the real-school path:
                // a demo follow-along send is not a school sending a template.
                // Reported before the demo-only guard.
                $skip($blocked);

                continue;
            }
            if (! $isDemo && $demoOnly) {
                // Outer fallback: while the demo-only guard is on, nothing can
                // leave a real school, whatever the release says.
                $skip('Not a demo school: release messages are sent only in the demo for now');

                continue;
            }

            $text = $this->message($school, $anchor, (int) $studentId, $link);
            if ($text === null) {
                $skip('No marks for this exam');

                continue;
            }

            $released[] = ['code' => $code, 'class' => trim(($link->section?->name ?? '') . ' ' . ($link->stream ?? ''))];

            [$bindings, $refused] = $this->recipients((int) $release->school_id, (int) $studentId, $isDemo);
            foreach ($refused as [$row, $reason]) {
                $skip($reason, $this->mask((string) $row->phone));
            }
            if ($bindings->isEmpty()) {
                if ($refused === []) {
                    $skip($isDemo ? 'No number is following this student' : 'No approved, linked parent for this student');
                }

                continue;
            }

            foreach ($bindings as $binding) {
                $masked = $this->mask((string) $binding->phone);
                $key = $this->dedupeKey((string) $binding->phone, (int) $studentId);
                if (isset($alreadySent[$key])) {
                    $skip('Already sent to this number', $masked);

                    continue;
                }

                $messages[] = $identity + ['to' => $masked, 'status' => 'queued', 'reason' => null, 'key' => $key, 'attempts' => 0,
                    'send' => ['binding' => (int) $binding->id, 'student' => (int) $studentId, 'link' => (int) $link->id]];
                $alreadySent[$key] = true;
                $jobs[] = new SendMarksReleaseMessage((int) $release->id, (int) $binding->id, (int) $studentId, (int) $link->id, $key);
            }
        }

        $webhookCounts = ($repliesOn && $isDemo) ? [
            'learners' => count($released),
            'classes' => count(array_unique(array_column($released, 'class'))),
        ] : null;

        return [
            $this->totals([
                'messages' => $messages,
                'webhook' => $webhookCounts !== null ? 'pending' : 'not sent',
            ]),
            $jobs,
            $webhookCounts,
        ];
    }

    /** @var array<int, true> release ids whose refusal was already logged */
    private static array $webhookRefusedLogged = [];

    /**
     * A pilot list. People who were not chosen are absent from the log and are not messaged.
     * The webhook third value is counts only (learners, classes), and only for a demo school
     * while replies are on. Learner codes never leave the app.
     *
     * @return array{0: array<string, mixed>, 1: array<int, SendMarksReleaseMessage>, 2: array{learners: int, classes: int}|null}
     */
    private function deliverChosen(MarksRelease $release): array
    {
        $school = $release->school;
        $anchor = $release->exam;
        $schoolId = (int) $release->school_id;
        $isDemo = (int) ($school?->is_demo ?? 0) === 1;
        $messages = [];
        $jobs = [];
        $released = [];
        $releasedCodes = [];
        $alreadySent = $this->alreadySent($release, ['sent', 'queued', 'retrying']);
        $roster = $this->roster($schoolId, $anchor, $release->standardLink);
        $blocker = $this->sendBlocker($release, $isDemo);

        foreach ($this->storePilot($release->pilot_recipients) ?? [] as $entry) {
            $studentId = $entry['student_id'];
            $link = $roster[$studentId] ?? null;
            $student = User::query()->where('school_id', $schoolId)->whereKey($studentId)->first();
            $code = $this->studentCode($schoolId, $studentId);
            $name = trim((string) ($student?->name ?? ''));
            $className = $link ? trim(($link->section?->name ?? '').' '.($link->stream ?? '')) : '';

            foreach ($this->chosenPeople($schoolId, $studentId, $entry['parent_id'], $isDemo, $link) as $person) {
                $identity = [
                    'student' => $code,
                    'name' => $name !== '' ? $name : $code,
                    'parent' => $person['parent_name'],
                    'class' => $className,
                ];
                $skip = function (string $reason, ?string $to = null) use (&$messages, $identity): void {
                    $messages[] = $identity + ['to' => $to, 'status' => 'skipped', 'reason' => $reason];
                };

                if ($person['reason'] !== null) {
                    $skip($person['reason'], $person['masked']);

                    continue;
                }
                if ($blocker !== null) {
                    $skip($blocker, $person['masked']);

                    continue;
                }
                if ($link === null || $person['wa_id'] === null || $person['phone'] === null) {
                    $skip('This parent has no number', $person['masked']);

                    continue;
                }

                $text = $this->message($school, $anchor, $studentId, $link);
                if ($text === null) {
                    $skip('No marks for this exam', $person['masked']);

                    continue;
                }

                $key = $this->dedupeKey($person['phone'], $studentId);
                if (isset($alreadySent[$key])) {
                    $skip('Already sent to this number', $person['masked']);

                    continue;
                }

                if (! isset($releasedCodes[$code])) {
                    $released[] = ['code' => $code, 'class' => $className];
                    $releasedCodes[$code] = true;
                }
                $messages[] = $identity + [
                    'to' => $person['masked'],
                    'status' => 'queued',
                    'reason' => null,
                    'key' => $key,
                    'attempts' => 0,
                    'send' => ['binding' => (int) $person['wa_id'], 'student' => (int) $studentId, 'link' => (int) $link->id],
                ];
                $alreadySent[$key] = true;
                $jobs[] = new SendMarksReleaseMessage((int) $release->id, (int) $person['wa_id'], $studentId, (int) $link->id, $key);
            }
        }

        $webhookCounts = ((bool) config('services.whatsapp.replies_enabled') && $isDemo) ? [
            'learners' => count($released),
            'classes' => count(array_unique(array_column($released, 'class'))),
        ] : null;

        return [
            $this->totals([
                'messages' => $messages,
                'webhook' => $webhookCounts !== null ? 'pending' : 'not sent',
            ]),
            $jobs,
            $webhookCounts,
        ];
    }

    /** Dispatch the demo webhook job. Counts only; no learner data leaves the app. */
    public static function queueDemoWebhook(int $releaseId, array $counts): void
    {
        dispatch(new \App\Jobs\SendDemoMarksReleaseWebhook(
            $releaseId,
            (int) ($counts['learners'] ?? 0),
            (int) ($counts['classes'] ?? 0),
        ));
    }

    /**
     * Post the demo webhook for one release, after every gate passes.
     *
     * Gates, in order: enabled flag (default false), environment allow-list
     * (local/staging/testing), the school is a demo school, URL and secret are
     * set, and the URL is https. Production always refuses, even when every
     * other gate is open. A refusal logs once per release, without the URL or
     * the secret.
     */
    public function sendDemoWebhook(int $releaseId, int $learners, int $classes): string
    {
        $release = MarksRelease::with(['school', 'exam'])->find($releaseId);
        if ($release === null) {
            return 'not sent: release not found';
        }

        $status = $this->postWebhook($release, $learners, $classes);

        $fresh = MarksRelease::query()
            ->where('school_id', $release->school_id)
            ->whereKey($releaseId)
            ->first();
        if ($fresh !== null) {
            $result = $fresh->result ?? [];
            $result['webhook'] = $status;
            $fresh->forceFill(['result' => $result])->save();
        }

        return $status;
    }

    private function postWebhook(MarksRelease $release, int $learners, int $classes): string
    {
        $refuse = function (string $reason) use ($release): string {
            if (! isset(self::$webhookRefusedLogged[(int) $release->id])) {
                self::$webhookRefusedLogged[(int) $release->id] = true;
                Log::info('Demo release webhook refused', [
                    'release_id' => (int) $release->id,
                    'reason' => $reason,
                ]);
            }

            return 'not sent: '.$reason;
        };

        if (! (bool) config('klassapp.demo.release_webhook_enabled', false)) {
            return $refuse('the demo webhook flag is off');
        }

        if (! app()->environment(['local', 'staging', 'testing'])) {
            return $refuse('not a demo environment');
        }

        if ((int) ($release->school?->is_demo ?? 0) !== 1) {
            return $refuse('not a demo school');
        }

        $url = trim((string) config('klassapp.demo.release_webhook_url'));
        $secret = (string) config('klassapp.demo.release_webhook_secret');
        if ($url === '' || $secret === '') {
            return 'not configured';
        }
        if (! str_starts_with($url, 'https://')) {
            return 'not sent: the URL must use https';
        }

        $body = json_encode([
            'event' => 'marks.released',
            'release_id' => (int) $release->id,
            'exam' => $this->examLabel($release->exam),
            'learners' => $learners,
            'classes' => $classes,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        try {
            $response = Http::timeout(5)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'X-KlassApp-Signature' => 'sha256=' . hash_hmac('sha256', $body, $secret),
                ])
                ->withBody($body, 'application/json')
                ->post($url);

            return $response->successful() ? 'sent' : 'failed: HTTP ' . $response->status();
        } catch (\Throwable $e) {
            Log::warning('Marks release webhook failed', ['release_id' => $release->id, 'error' => $e->getMessage()]);

            return 'failed: no response';
        }
    }

    /** Why a real-school release may not send right now, or null when it may. */
    private function realSendBlocker(MarksRelease $release): ?string
    {
        if (! (bool) $release->whatsapp_send) {
            return 'WhatsApp was switched off for this release';
        }

        return app(TemplateGate::class)->blocker(TemplateGate::RESULTS_RELEASED);
    }

    /**
     * Who a release messages for one learner. This is the one rule behind every WhatsApp count: the
     * release form, the pilot list, the preview, the send and the admin dashboard. A demo school
     * messages the numbers following the learner in the demo; any other school messages approved,
     * linked parents who have a number and have not opted out.
     *
     * @return array{0: Collection<int, WhatsAppUser>, 1: list<array{0: WhatsAppUser, 1: string}>}
     */
    public function recipients(int $schoolId, int $studentId, bool $isDemo): array
    {
        if ($isDemo) {
            return [$this->activeBindings($schoolId, $studentId)->filter(fn (WhatsAppUser $row) => trim((string) $row->phone) !== '')->values(), []];
        }

        return $this->parentRecipients($schoolId, $studentId);
    }

    /**
     * How many WhatsApp numbers a release to these learners would message: each number once.
     *
     * @param  iterable<int>  $studentIds
     */
    public function reachCount(int $schoolId, iterable $studentIds): int
    {
        $isDemo = $this->isDemoSchool($schoolId);
        $numbers = [];
        foreach ($studentIds as $studentId) {
            [$eligible] = $this->recipients($schoolId, (int) $studentId, $isDemo);
            foreach ($eligible as $row) {
                $numbers[preg_replace('/\D+/', '', (string) $row->phone)] = true;
            }
        }

        return count($numbers);
    }

    /** The admin dashboard's "parents reachable": every active learner of the school, by the same rule. */
    public function schoolReach(int $schoolId): int
    {
        $students = User::query()->where('school_id', $schoolId)->where('usergroup_id', 6)->where('status', 'active')->pluck('id');

        return $this->reachCount($schoolId, $students);
    }

    public function isDemoSchool(int $schoolId): bool
    {
        return (int) (School::query()->whereKey($schoolId)->value('is_demo') ?? 0) === 1;
    }

    /**
     * The approved, linked, opted-in parents of one student.
     *
     * @return array{0: Collection<int, WhatsAppUser>, 1: array<int, array{0: WhatsAppUser, 1: string}>}
     */
    private function parentRecipients(int $schoolId, int $studentId): array
    {
        $links = StudentParentLink::query()
            ->where('school_id', $schoolId)
            ->where('student_id', $studentId)
            ->orderBy('id')
            ->get();

        $rows = WhatsAppUser::query()
            ->where('school_id', $schoolId)
            ->whereIn('user_id', $links->pluck('parent_id')->map(fn ($id) => (int) $id)->all())
            ->orderBy('id')
            ->get(['id', 'phone', 'user_id', 'opted_in'])
            ->keyBy(fn (WhatsAppUser $row) => (int) $row->user_id);

        $eligible = collect();
        $refused = [];
        foreach ($links as $link) {
            $row = $rows->get((int) $link->parent_id);
            if ($row === null) {
                continue; // no number on file: nothing to send to, and nothing to explain
            }
            if ((int) $link->status !== 1) {
                $refused[] = [$row, 'This parent link is not approved'];

                continue;
            }
            if (! (bool) $row->opted_in) {
                $refused[] = [$row, 'This parent opted out of WhatsApp results'];

                continue;
            }
            if (trim((string) $row->phone) === '') {
                continue; // no number to message
            }
            $eligible->push($row);
        }

        return [$eligible, $refused];
    }

    /** One parent by WhatsApp row id, still approved and still opted in. */
    private function parentRecipientById(int $schoolId, int $studentId, int $whatsappUserId): ?WhatsAppUser
    {
        [$eligible] = $this->parentRecipients($schoolId, $studentId);

        return $eligible->firstWhere('id', $whatsappUserId);
    }

    /** Numbers with an active BIND to this student (inside the TTL), in this school. */
    private function activeBindings(int $schoolId, int $studentId): Collection
    {
        return WhatsAppUser::query()
            ->where('school_id', $schoolId)
            ->where('demo_student_id', $studentId)
            ->whereNotNull('user_id')
            ->where('opted_in', true)
            ->whereNotNull('demo_linked_at')
            ->where('demo_linked_at', '>', DemoFollowAlong::bindCutoff())
            ->orderBy('id')
            ->get(['id', 'phone', 'user_id']);
    }

    /**
     * Numbers that already got (or are about to get) this exam for a student, in any other release.
     *
     * @param  array<int, string>  $statuses
     * @return array<string, true>
     */
    private function alreadySent(MarksRelease $release, array $statuses = ['sent']): array
    {
        $sameExam = Exam::query()
            ->where('school_id', $release->school_id)
            ->where('exam_type_id', $release->exam->exam_type_id)
            ->where('academic_term_id', $release->exam->academic_term_id)
            ->pluck('id');

        $keys = [];
        MarksRelease::query()
            ->where('school_id', $release->school_id)
            ->whereIn('exam_id', $sameExam)
            ->whereKeyNot($release->id)
            ->whereNotNull('result')
            ->get(['id', 'result'])
            ->each(function (MarksRelease $other) use (&$keys, $statuses) {
                foreach (($other->result['messages'] ?? []) as $m) {
                    if (in_array($m['status'] ?? '', $statuses, true) && isset($m['key'])) {
                        $keys[$m['key']] = true;
                    }
                }
            });

        return $keys;
    }

    private function dedupeKey(string $phone, int $studentId): string
    {
        return hash('sha256', preg_replace('/\D+/', '', $phone) . '|' . $studentId);
    }

    /**
     * Students in scope, with the class used to read their marks.
     *
     * The current sitting uses this year's enrolment in the released class.
     * An older sitting uses the students who have marks for that exam. The
     * current class list is the wrong roster once pupils have moved on.
     *
     * @return \Generator<int, array{0:int, 1:StandardLink}>
     */
    private function students(int $schoolId, Exam $anchor, ?StandardLink $link): \Generator
    {
        if ($this->isPastSitting($anchor)) {
            yield from $this->studentsWhoSat($schoolId, $anchor, $link);

            return;
        }

        $sections = Exam::query()
            ->where('school_id', $schoolId)
            ->where('exam_type_id', $anchor->exam_type_id)
            ->where('academic_term_id', $anchor->academic_term_id)
            ->whereNull('deleted_at')
            ->pluck('section_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        // An exam sits on the base class. Learners are enrolled on its streams.
        $sectionIds = $link
            ? $this->withStreamSections($schoolId, [(int) $link->section_id])
            : $this->withStreamSections($schoolId, $sections);

        $links = StandardLink::query()->with('section')->where('school_id', $schoolId)
            ->whereIn('academic_year_id', $this->currentYearIds($schoolId))
            ->whereIn('section_id', $sectionIds === [] ? [-1] : $sectionIds)
            ->orderBy('section_id')->orderBy('stream')->get();

        foreach ($links as $classLink) {
            $ids = StudentAcademic::query()
                ->where('school_id', $schoolId)
                ->where('standardLink_id', $classLink->id)
                ->whereIn('academic_year_id', $this->currentYearIds($schoolId))
                ->orderBy('user_id')
                ->pluck('user_id');
            foreach ($ids as $id) {
                yield [(int) $id, $classLink];
            }
        }
    }

    /**
     * Students with marks for this sitting, in this school. Not the current class.
     *
     * @return \Generator<int, array{0:int, 1:StandardLink}>
     */
    private function studentsWhoSat(int $schoolId, Exam $anchor, ?StandardLink $link): \Generator
    {
        $exams = Exam::query()
            ->where('school_id', $schoolId)
            ->where('exam_type_id', $anchor->exam_type_id)
            ->where('academic_term_id', $anchor->academic_term_id)
            ->when($link !== null, fn ($query) => $query->where('section_id', $link->section_id))
            ->whereNull('deleted_at')
            ->get(['id', 'section_id']);

        if ($exams->isEmpty()) {
            return;
        }

        $sectionByExam = [];
        foreach ($exams as $exam) {
            $sectionByExam[(int) $exam->id] = (int) $exam->section_id;
        }

        $rows = Marks::query()
            ->where('school_id', $schoolId)
            ->whereIn('exam_id', array_keys($sectionByExam))
            ->orderBy('student_id')
            ->get(['student_id', 'exam_id', 'section_id']);

        if ($rows->isEmpty()) {
            return;
        }

        $allowed = User::query()
            ->where('school_id', $schoolId)
            ->whereIn('id', $rows->pluck('student_id')->unique()->all())
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->flip();

        $seen = [];
        foreach ($rows as $mark) {
            $studentId = (int) $mark->student_id;
            if (! isset($allowed[$studentId])) {
                continue;
            }
            $sectionId = (int) ($mark->section_id ?: ($sectionByExam[(int) $mark->exam_id] ?? 0));
            if ($sectionId === 0) {
                continue;
            }
            if ($link !== null && $sectionId !== (int) $link->section_id) {
                continue;
            }
            $key = $studentId.'-'.$sectionId;
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $classLink = $this->linkForSatSection($schoolId, $anchor, $sectionId, $link);
            if ($classLink === null) {
                continue;
            }
            yield [$studentId, $classLink];
        }
    }

    /** The class whose section the exam belongs to, so the marks lookup stays on that sitting. */
    private function linkForSatSection(int $schoolId, Exam $anchor, int $sectionId, ?StandardLink $selected): ?StandardLink
    {
        if ($selected !== null && (int) $selected->section_id === $sectionId) {
            $selected->loadMissing('section');

            return $selected;
        }

        $yearId = (int) $anchor->academic_year_id;
        $historical = StandardLink::query()
            ->with('section')
            ->where('school_id', $schoolId)
            ->where('section_id', $sectionId)
            ->when($yearId > 0, fn ($query) => $query->where('academic_year_id', $yearId))
            ->orderBy('id')
            ->first();
        if ($historical !== null) {
            return $historical;
        }

        return StandardLink::query()
            ->with('section')
            ->where('school_id', $schoolId)
            ->where('section_id', $sectionId)
            ->orderBy('id')
            ->first();
    }

    /**
     * Body variables for results_released: parent, school, student, sitting.
     *
     * @return array{0:string,1:string,2:string,3:string}
     */
    private function resultsReleasedVariables(MarksRelease $release, WhatsAppUser $parentRow, int $studentId): array
    {
        $schoolId = (int) $release->school_id;
        $parent = User::query()->where('school_id', $schoolId)->whereKey($parentRow->user_id)->first();
        $student = User::query()->where('school_id', $schoolId)->whereKey($studentId)->first();
        $release->loadMissing(['exam.examType', 'exam.academicTerm', 'school']);

        return [
            $this->templateParameter((string) ($parent?->name ?? ''), 'Parent'),
            $this->templateParameter((string) ($release->school?->name ?? ''), 'The school'),
            $this->templateParameter((string) ($student?->name ?? ''), 'your child'),
            $this->templateParameter($release->exam ? $this->examLabel($release->exam) : '', 'results'),
        ];
    }

    private function templateParameter(string $value, string $fallback): string
    {
        $value = trim((string) preg_replace('/\s+/u', ' ', $value));

        return $value !== '' ? $value : $fallback;
    }

    private function message(?School $school, Exam $anchor, int $studentId, StandardLink $link): ?string
    {
        $student = User::query()->where('school_id', $anchor->school_id)->whereKey($studentId)->first();
        if (! $student) {
            return null;
        }
        $exam = LatestExamMarks::forExam((int) $anchor->school_id, (int) $link->section_id, $anchor, $studentId);
        if ($exam['subjects'] === []) {
            return null;
        }
        $exam = app(DisplayedGrade::class)->applyToBundle((int) $anchor->school_id, $anchor, (int) $link->section_id, $studentId, $exam);
        if ($exam['marks']->isEmpty()) {
            return null;
        }
        $class = trim(($link->section?->name ?? '') . ' ' . ($link->stream ?? ''));

        return '📣 *' . ($school?->name ?? 'The school') . "* has released marks.\n\n"
            . app(DemoBindReplies::class)->renderMarks((string) $student->name, $class, $exam);
    }

    private function studentCode(int $schoolId, int $studentId): string
    {
        $kls = (string) User::query()->where('school_id', $schoolId)->whereKey($studentId)->value('registration_number');

        return DemoStudentCode::fromKls($kls) ?? ('#' . $studentId);
    }

    /** Only the last three digits are kept for the result view and the audit log. */
    private function mask(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        return '•••' . substr($digits, -3);
    }

    /**
     * The class being released: its base section and that class's stream sections.
     * Another class that shares the exam set is not included. Scope is section id,
     * never the grading-band standard id.
     *
     * @return list<int>
     */
    private function sectionsInClass(int $schoolId, int $sectionId): array
    {
        return $this->withStreamSections($schoolId, [$this->baseSectionId($schoolId, $sectionId)]);
    }

    /** The section itself, or the shorter class it is a stream of ("Primary Five E" → "Primary Five"). */
    private function baseSectionId(int $schoolId, int $sectionId): int
    {
        if ($sectionId <= 0) {
            return $sectionId;
        }

        $sections = Section::query()->where('school_id', $schoolId)->get(['id', 'name']);
        $current = $sections->firstWhere('id', $sectionId);
        if ($current === null) {
            return $sectionId;
        }

        $name = trim((string) $current->name);
        $base = $sections
            ->filter(function ($candidate) use ($current, $name) {
                $candidateName = trim((string) $candidate->name);

                return (int) $candidate->id !== (int) $current->id
                    && $candidateName !== ''
                    && str_starts_with($name, $candidateName.' ');
            })
            ->sortBy(fn ($candidate) => strlen(trim((string) $candidate->name)))
            ->first();

        return $base !== null ? (int) $base->id : $sectionId;
    }

    /**
     * The exam's class, plus every stream section whose name starts with that
     * class name. "Primary Five" includes "Primary Five E" and "Primary Five W".
     *
     * @param  list<int>  $sectionIds
     * @return list<int>
     */
    private function withStreamSections(int $schoolId, array $sectionIds): array
    {
        $sections = Section::query()->where('school_id', $schoolId)->get(['id', 'name']);
        $ids = array_values(array_unique(array_map(fn ($id) => (int) $id, $sectionIds)));

        foreach ($sections->whereIn('id', $ids) as $base) {
            $prefix = trim((string) $base->name);
            if ($prefix === '') {
                continue;
            }
            $prefix .= ' ';
            foreach ($sections as $candidate) {
                if ((int) $candidate->id === (int) $base->id) {
                    continue;
                }
                if (str_starts_with(trim((string) $candidate->name), $prefix)) {
                    $ids[] = (int) $candidate->id;
                }
            }
        }

        return array_values(array_unique($ids));
    }

    /** @return array<int, int> */
    private function currentYearIds(int $schoolId): array
    {
        return DB::table('academic_years')->where('school_id', $schoolId)->where('status', 1)->pluck('id')->map(fn ($id) => (int) $id)->all();
    }
}
