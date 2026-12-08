<?php

namespace App\Http\Controllers;

use App\Models\Academics\Exam;
use App\Models\Academics\ExamMarksSubmission;
use App\Models\MarksRelease;
use App\Models\User;
use App\Support\ClassLevelOrder;
use App\Services\Marks\MarksSubmissionService;
use App\Services\MarksRelease\MarksReleaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * "Release marks" for school admins and head teachers (/admin/marks/releases)
 * and class teachers (/teacher/marks/releases): choose, preview, confirm, see
 * the result. The service decides who may release which class.
 */
class MarksReleaseController extends Controller
{
    public function __construct(private readonly MarksReleaseService $releases) {}

    public function index(Request $request): View
    {
        $user = $this->user();
        $linkIds = $this->releases->links($user)->pluck('id')->all();
        $list = MarksRelease::query()
            ->with(['exam.examType', 'exam.academicTerm', 'standardLink.section'])
            ->where('school_id', $user->school_id)
            ->when(! $this->releases->isSchoolAdmin($user), fn ($q) => $q->where('scope', 'class')->whereIn('standard_link_id', $linkIds))
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return view('marks-releases.index', $this->shared($request) + [
            'list' => $list,
            'releaserNames' => $this->releaserNames($user, $list->pluck('created_by')),
        ]);
    }

    public function create(Request $request): View
    {
        $user = $this->user();
        $exams = $this->releases->exams($user);
        $links = $this->releases->links($user);
        $isAdmin = $this->releases->isSchoolAdmin($user);
        $old = $this->oldInput($request, $exams, $links, $isAdmin);

        return view('marks-releases.create', $this->page($request, $user, $exams, $links, $isAdmin, $old, false));
    }

    public function preview(Request $request): View
    {
        try {
            return $this->previewRelease($request);
        } catch (ValidationException $exception) {
            $this->sendFailureToReleaseForm($request, $exception);
            throw $exception;
        }
    }

    private function previewRelease(Request $request): View
    {
        $user = $this->user();
        $data = $this->validated($request);
        $exams = $this->releases->exams($user);
        $links = $this->releases->links($user);
        $isAdmin = $this->releases->isSchoolAdmin($user);
        $timezone = $this->releases->timezone($data['timezone']);
        $when = $data['when'] === 'schedule' ? $this->releases->scheduledAt($data['scheduled_for'], $timezone) : null;

        return view('marks-releases.create', [
            'whenLabel' => $when ? $when->setTimezone($timezone)->format('D j M Y, H:i') . ' (' . $timezone . ')' : 'Now',
        ] + $this->page($request, $user, $exams, $links, $isAdmin, [
            'exam_id' => $data['exam_id'],
            'standard_link_id' => $data['standard_link_id'],
            'class' => $data['class'],
            'stream' => $data['stream'],
            'when' => $data['when'],
            'scheduled_for' => $data['scheduled_for'] ?? '',
            'timezone' => $timezone,
            'confirm_past' => $data['confirm_past'],
            'whatsapp_send' => $data['whatsapp_send'],
            'pilot' => $data['pilot'],
            'pilot_learners' => $data['pilot_learners'],
            'pilot_parents' => $data['pilot_parents'],
            'pilot_recipients' => $data['pilot_recipients'],
        ], true));
    }

    public function store(Request $request): RedirectResponse|View
    {
        try {
            return $this->storeRelease($request);
        } catch (ValidationException $exception) {
            // The confirm step is often reached from the preview POST. Sending
            // the error back there is a GET to a POST-only URL, which is a 405,
            // and the approval message never renders.
            $this->sendFailureToReleaseForm($request, $exception);
            throw $exception;
        }
    }

    private function storeRelease(Request $request): RedirectResponse|View
    {
        $user = $this->user();
        $data = $this->validated($request);
        // A pilot is never released on the first post. The preview names every
        // recipient and the message, and only the confirm step may send.
        if ($data['pilot_recipients'] !== null && ! $data['pilot_confirmed']) {
            return $this->preview($request);
        }
        // The same class list the screen used, whether it came from the
        // class/stream picker, a standard_link_id on the URL, or both.
        $targets = $this->releaseTargets($user, $data);
        if ($this->needsReason($user, $data['exam_id'], $targets) && $data['release_reason'] === '') {
            throw ValidationException::withMessages([
                'release_reason' => 'This sitting has already been released. Say why it is being released again.',
            ]);
        }
        $localWhen = $data['when'] === 'schedule' ? $data['scheduled_for'] : null;
        $created = [];
        if ($targets === null) {
            $created[] = $this->releases->create($user, $data['exam_id'], null, $localWhen, $data['timezone'], $data['confirm_past'], $data['whatsapp_send'], $data['release_reason'], $data['pilot_recipients']);
        } else {
            // Every class is checked before any release row is written.
            foreach ($targets as $linkId) {
                [$anchor, $link] = $this->releases->authorise($user, $data['exam_id'], $linkId);
                $this->releases->requireApproval($user, $anchor, $link);
                $this->releases->requirePastConfirmation($anchor, $data['confirm_past']);
            }
            foreach ($targets as $linkId) {
                $created[] = $this->releases->create($user, $data['exam_id'], $linkId, $localWhen, $data['timezone'], $data['confirm_past'], $data['whatsapp_send'], $data['release_reason'], $data['pilot_recipients']);
            }
        }
        if ($data['when'] !== 'schedule') {
            foreach ($created as $release) {
                $this->releases->run($release->id);
            }
        }
        if (count($created) === 1) {
            $redirect = redirect()->route($this->area($request) . '.marks.releases.show', $created[0]->id);
            if ($data['when'] === 'schedule') {
                return $redirect;
            }
            $fresh = $created[0]->fresh();
            if (! (bool) $fresh->whatsapp_send && ! $this->releases->isDemoSchool((int) $fresh->school_id)) {
                return $redirect->with('status', 'Released. Families see the marks in KlassApp.');
            }
            $queued = $this->releases->queuedCount($fresh);

            return $redirect->with('status', 'Queued ' . $queued . ' ' . ($queued === 1 ? 'message' : 'messages') . '. Refresh this page to see each one sent.');
        }

        $verb = $data['when'] === 'schedule' ? 'Scheduled' : 'Queued';

        return redirect()->route($this->area($request) . '.marks.releases.index')
            ->with('status', $verb . ' ' . count($created) . ' classes.');
    }

    public function show(Request $request, int $release): View
    {
        $user = $this->viewer();
        $row = MarksRelease::query()
            ->with(['exam.examType', 'exam.academicTerm', 'exam.section', 'standardLink.section', 'creator'])
            ->where('school_id', $user->school_id)
            ->findOrFail($release);
        if (! $this->canReopenSitting($user)
            && ! $this->releases->isSchoolAdmin($user)
            && ! ($row->scope === 'class' && $this->releases->links($user)->contains('id', $row->standard_link_id))) {
            abort(404);
        }

        $releasedBy = null;
        if ($row->created_by) {
            $releasedBy = User::query()
                ->where('school_id', $user->school_id)
                ->where('id', (int) $row->created_by)
                ->value('name');
        }

        $classTeacherId = (int) ($row->standardLink?->class_teacher_id ?: $row->standardLink?->section?->class_teacher_id ?: 0);
        $classTeacher = $classTeacherId > 0
            ? User::query()->where('school_id', $user->school_id)->whereKey($classTeacherId)->value('name')
            : null;

        return view('marks-releases.show', $this->shared($request) + [
            'release' => $row,
            'releasedBy' => $releasedBy,
            'classTeacher' => $classTeacher,
            'canManageSchedule' => $this->releases->isSchoolAdmin($user)
                || ($row->scope === 'class' && $this->releases->links($user)->contains('id', $row->standard_link_id)),
            'canReopen' => $this->canReopenSitting($user)
                && $row->status === MarksRelease::STATUS_RELEASED
                && $row->released_at !== null,
            'reopenOpen' => $request->session()->get('errors')?->has('reason') === true,
        ]);
    }

    public function reopen(Request $request, int $release, MarksSubmissionService $submissions): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $this->canReopenSitting($user), 403);

        $row = MarksRelease::query()
            ->with(['exam', 'standardLink'])
            ->where('school_id', $user->school_id)
            ->findOrFail($release);

        if ($row->status !== MarksRelease::STATUS_RELEASED || $row->released_at === null) {
            throw ValidationException::withMessages([
                'reason' => 'Only a released set can be reopened.',
            ]);
        }

        $reason = trim((string) $request->input('reason', ''));
        if (mb_strlen($reason) < 10) {
            throw ValidationException::withMessages([
                'reason' => 'Give a reason of at least 10 characters.',
            ]);
        }
        if (mb_strlen($reason) > 500) {
            throw ValidationException::withMessages([
                'reason' => 'Keep the reason under 500 characters.',
            ]);
        }

        $anchor = $row->exam;
        abort_if($anchor === null, 404);

        $examIds = Exam::query()
            ->where('school_id', $row->school_id)
            ->where('exam_type_id', $anchor->exam_type_id)
            ->where('academic_term_id', $anchor->academic_term_id)
            ->whereNull('deleted_at')
            ->when($row->scope !== 'school', function ($query) use ($row, $anchor): void {
                $sectionId = (int) ($row->standardLink?->section_id ?: $anchor->section_id);
                $query->where('section_id', $sectionId);
            })
            ->pluck('id');

        $locked = ExamMarksSubmission::query()
            ->where('school_id', $row->school_id)
            ->whereIn('exam_id', $examIds)
            ->get()
            ->filter(fn (ExamMarksSubmission $submission): bool => $submission->isLocked() || $submission->isApproved());

        if ($locked->isEmpty()) {
            throw ValidationException::withMessages([
                'reason' => 'Only a locked or approved subject can be reopened.',
            ]);
        }

        foreach ($locked as $submission) {
            $exam = Exam::query()->where('school_id', $row->school_id)->whereKey($submission->exam_id)->first();
            if ($exam === null) {
                continue;
            }
            $submissions->reopen($user, $exam, (int) $submission->class_id, (int) $submission->subject_id, $reason, (int) $row->id);
        }

        // Unlock editing. The frozen mix and the released time stay, so families
        // keep the report they already have until the next release.
        if ($row->status === MarksRelease::STATUS_RELEASED) {
            $row->forceFill(['status' => MarksRelease::STATUS_REOPENED])->save();
        }

        return redirect()
            ->route('admin.marks.releases.show', $row)
            ->with('status', 'Reopened. Families keep seeing the released results until you release again.');
    }

    /** Cancel a scheduled release (R7 state 3). The sitting's marks unlock. */
    public function cancelSchedule(Request $request, int $release): RedirectResponse
    {
        $row = $this->releases->cancelSchedule($this->user(), $release);

        return redirect()
            ->route($this->area($request).'.marks.releases.show', $row)
            ->with('status', 'Schedule cancelled. Nothing was sent, and the marks can be changed again.');
    }

    /** "Try again" for one failed WhatsApp message. */
    public function retryMessage(Request $request, int $release): RedirectResponse
    {
        $this->releases->retryMessage($this->user(), $release, (string) $request->input('key', ''));

        return redirect()
            ->route($this->area($request).'.marks.releases.show', $release)
            ->with('status', 'Trying that message again. Refresh this page in a moment.');
    }

    /** Move a scheduled release to a new time, or to now. */
    public function changeSchedule(Request $request, int $release): RedirectResponse
    {
        $when = $request->input('when') === 'now' ? null : (string) $request->input('scheduled_for', '');
        if ($when !== null && trim($when) === '') {
            throw ValidationException::withMessages(['scheduled_for' => 'Enter a date and time.']);
        }
        $row = $this->releases->changeSchedule($this->user(), $release, $when);
        if ($when === null) {
            $this->releases->run((int) $row->id);
        }

        return redirect()
            ->route($this->area($request).'.marks.releases.show', $row)
            ->with('status', $when === null ? 'Released.' : 'Schedule changed.');
    }

    /**
     * @return array{exam_id:int, standard_link_id:int|null, class:string, stream:string, when:string, scheduled_for:string|null, timezone:string|null, confirm_past:bool, whatsapp_send:bool, pilot:string, pilot_learners:list<int>, pilot_parents:list<string>, pilot_recipients:list<array{student_id:int, parent_id:int|null}>|null, pilot_confirmed:bool, release_reason:string}
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'exam_id' => ['required', 'integer'],
            'standard_link_id' => ['nullable', 'integer'],
            'class' => ['nullable', 'string', 'max:80'],
            'stream' => ['nullable', 'string', 'max:40'],
            'when' => ['required', 'in:now,schedule'],
            'scheduled_for' => ['nullable', 'required_if:when,schedule', 'date_format:Y-m-d\TH:i'],
            'timezone' => ['nullable', 'string', 'max:64'],
            'confirm_past' => ['nullable', 'boolean'],
            'whatsapp_send' => ['nullable', 'boolean'],
            'release_reason' => ['nullable', 'string', 'max:500'],
            'pilot' => ['nullable', 'in:class,chosen'],
            'pilot_learners' => ['nullable', 'array'],
            'pilot_learners.*' => ['integer'],
            'pilot_parents' => ['nullable', 'array'],
            'pilot_parents.*' => ['string', 'max:40'],
            'pilot_confirmed' => ['nullable', 'boolean'],
        ]);

        $pilot = ($data['pilot'] ?? 'class') === 'chosen' ? 'chosen' : 'class';
        $learners = array_map('intval', $data['pilot_learners'] ?? []);
        $parents = array_map(fn ($token) => trim((string) $token), $data['pilot_parents'] ?? []);
        $recipients = $this->releases->chosenRecipients($pilot, $learners, $parents);
        if ($recipients === []) {
            throw ValidationException::withMessages([
                'pilot' => 'Choose at least one parent or learner. The class is not told.',
            ]);
        }

        return [
            'exam_id' => (int) $data['exam_id'],
            'standard_link_id' => isset($data['standard_link_id']) && $data['standard_link_id'] !== '' ? (int) $data['standard_link_id'] : null,
            'class' => trim((string) ($data['class'] ?? '')),
            'stream' => trim((string) ($data['stream'] ?? '')),
            'when' => $data['when'],
            'scheduled_for' => $data['scheduled_for'] ?? null,
            'timezone' => $data['timezone'] ?? null,
            'confirm_past' => filter_var($data['confirm_past'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'whatsapp_send' => filter_var($data['whatsapp_send'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'release_reason' => trim((string) ($data['release_reason'] ?? '')),
            'pilot' => $pilot,
            'pilot_learners' => $learners,
            'pilot_parents' => $parents,
            'pilot_recipients' => $recipients,
            'pilot_confirmed' => filter_var($data['pilot_confirmed'] ?? false, FILTER_VALIDATE_BOOLEAN),
        ];
    }

    private function user(): \App\Models\User
    {
        $user = Auth::user();
        abort_unless($this->releases->canRelease($user), 403);

        return $user;
    }

    /**
     * A class teacher may open a release they made. Reopening is only for
     * an admin or head teacher of this school.
     */
    private function viewer(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);
        abort_unless($this->releases->canRelease($user) || $this->canReopenSitting($user), 403);

        return $user;
    }

    private function canReopenSitting(User $user): bool
    {
        return $user->school_id !== null && in_array((int) $user->usergroup_id, [1, 3, 4], true);
    }

    private function area(Request $request): string
    {
        return str_starts_with((string) $request->route()?->getName(), 'teacher.') ? 'teacher' : 'admin';
    }

    /**
     * Validation from confirm or preview belongs on the release form, which is a GET.
     * Never send the browser to the preview URL.
     */
    private function sendFailureToReleaseForm(Request $request, ValidationException $exception): void
    {
        if ($exception->redirectTo !== null) {
            return;
        }

        $exception->redirectTo(route($this->area($request).'.marks.releases.create'));
    }

    /**
     * @param  Collection<int, mixed>  $exams
     * @param  Collection<int, mixed>  $links
     * @param  array{exam_id:int, standard_link_id:?int, class?:string, stream?:string, when:string, scheduled_for:string, timezone:string}  $old
     * @return array<string, mixed>
     */
    private function page(Request $request, User $user, $exams, $links, bool $isAdmin, array $old, bool $confirming): array
    {
        $examId = (int) $old['exam_id'];
        $known = $exams->contains(fn ($exam) => (int) $exam['id'] === $examId);
        $class = trim((string) ($old['class'] ?? ''));
        $stream = trim((string) ($old['stream'] ?? ''));
        $examLinks = $known ? $this->examLinks($links, $exams->firstWhere('id', $examId)) : collect();
        if ($class !== '' && $stream !== '' && $this->filterLinks($examLinks, $class, $stream)->isEmpty()) {
            $stream = '';
        }
        $targets = null;
        if ($known && ($class !== '' || $stream !== '')) {
            $targets = $this->filterLinks($examLinks, $class, $stream)->map(fn ($link) => (int) $link->id)->all();
        } elseif ($known && ! empty($old['standard_link_id'])) {
            $targets = [(int) $old['standard_link_id']];
            $picked = $examLinks->firstWhere('id', (int) $old['standard_link_id']) ?? $links->firstWhere('id', (int) $old['standard_link_id']);
            if ($picked) {
                $class = trim((string) ($picked->section?->name ?? ''));
                $stream = trim((string) ($picked->stream ?? ''));
            }
        }
        $sheet = ($examId && $known)
            ? $this->sheetFor($user, $examId, $targets)
            : ['subjects' => [], 'groups' => []];
        $approvals = ($examId && $known)
            ? $this->approvalsFor($user, $examId, $targets)
            : [];
        $pastSitting = $examId && $known && $this->releases->sittingIsPast((int) $user->school_id, $examId);
        $previewId = $targets === null ? null : ($targets[0] ?? null);
        $previewMessage = ($examId && $known && $targets !== [])
            ? $this->releases->preview($user, $examId, $previewId)
            : '';
        $count = (int) array_sum(array_column($sheet['groups'], 'count'));
        $missingCount = 0;
        foreach ($sheet['groups'] as $group) {
            foreach ($group['students'] ?? [] as $student) {
                foreach ($sheet['subjects'] as $subject) {
                    if (($student['cells'][$subject['key']] ?? null) === null) {
                        $missingCount++;
                    }
                }
            }
        }
        $who = $this->audience($examLinks, $class, $stream, $targets);
        $selectedLinks = $targets === null
            ? $examLinks
            : $examLinks->whereIn('id', $targets)->values();
        $classCount = $selectedLinks
            ->map(fn ($link) => (int) $link->section_id)
            ->unique()
            ->filter(fn (int $id) => $id > 0)
            ->count();
        $examName = 'this exam';
        if ($known) {
            $label = (string) ($exams->firstWhere('id', $examId)['label'] ?? '');
            $typeName = trim(explode('·', $label)[0]);
            if ($typeName !== '') {
                $examName = $typeName;
            }
        }
        $classNoun = $classCount === 1 ? 'class' : 'classes';
        $action = ($old['when'] ?? 'now') === 'schedule' ? 'Schedule' : 'Release';
        $history = $this->releaseHistory($user, $known ? $examId : 0);
        $releaserNames = $this->releaserNames($user, $history->pluck('created_by'));
        $old['class'] = $class;
        $old['stream'] = $stream;
        $pilot = ($old['pilot'] ?? 'class') === 'chosen' ? 'chosen' : 'class';
        $old['pilot'] = $pilot;
        $recipients = array_key_exists('pilot_recipients', $old)
            ? $old['pilot_recipients']
            : $this->releases->chosenRecipients($pilot, $old['pilot_learners'] ?? [], $old['pilot_parents'] ?? []);
        $pilotLines = ($confirming && is_array($recipients) && $examId && $known)
            ? $this->pilotLines($user, $examId, $targets, $recipients, (bool) ($old['whatsapp_send'] ?? false))
            : [];

        return $this->shared($request) + [
            'exams' => $exams,
            'links' => $links,
            'isAdmin' => $isAdmin,
            'old' => $old,
            'classOptions' => $examLinks->map(fn ($link) => trim((string) ($link->section?->name ?? '')))->filter()->unique()->values(),
            'streamOptions' => $this->filterLinks($examLinks, $class, '')->map(fn ($link) => trim((string) ($link->stream ?? '')))->filter()->unique()->values(),
            'confirming' => $confirming,
            'whenLabel' => 'Now',
            'sheet' => $sheet,
            'missingCount' => $missingCount,
            'approvals' => $approvals,
            'pastSitting' => $pastSitting,
            'needsReason' => $examId > 0 && $known && $this->needsReason($user, $examId, $targets),
            'releaseReasonPrompt' => $this->releaseReasonPrompt($this->releasedClassNames($user, $examId, $known ? $targets : [])),
            'previewMessage' => $previewMessage,
            'pilotChoices' => ($examId && $known)
                ? $this->releases->pilotChoices($user, $examId, $targets)
                : [],
            'pilotLines' => $pilotLines,
            'audience' => ($examId && $known)
                ? $this->releases->audienceSummary($user, $examId, $targets)
                : ['classes' => [], 'parents' => 0, 'whatsapp' => 0],
            'subjectsApproved' => $approvals !== [] && collect($approvals)->every(fn (array $row) => $row['state'] === 'approved'),
            'wide' => count($sheet['subjects']) > 6,
            'examName' => $examName,
            'classCount' => $classCount,
            'buttonLabel' => $action.' '.$examName.' marks to '.$classCount.' '.$classNoun,
            'releaseTo' => $who . ' (' . $count . ' ' . ($count === 1 ? 'student' : 'students') . ')',
            'releaseHistory' => $history,
            'releaserNames' => $releaserNames,
            'releasedLock' => $this->lockFromHistory($history, $known ? $targets : [], $releaserNames),
        ];
    }

    /**
     * @param  Collection<int, mixed>  $exams
     * @param  Collection<int, mixed>  $links
     * @return array{exam_id:int, standard_link_id:?int, class:string, stream:string, when:string, scheduled_for:string, timezone:string}
     */
    private function oldInput(Request $request, $exams, $links, bool $isAdmin): array
    {
        // A failed save redirects back with the posted class. Prefer that over
        // the URL so the reason box matches the class that was refused.
        $examId = (int) (old('exam_id') ?: $request->input('exam_id') ?: ($exams->first()['id'] ?? 0));
        $class = trim((string) old('class', $request->input('class', '')));
        $stream = trim((string) old('stream', $request->input('stream', '')));
        $postedLink = old('standard_link_id', $request->input('standard_link_id'));
        $linkId = ($postedLink !== null && $postedLink !== '') ? (int) $postedLink : null;
        if (! $isAdmin && $class === '' && $stream === '' && ! $linkId) {
            $first = $links->first();
            if ($first) {
                $class = trim((string) ($first->section?->name ?? ''));
                $stream = trim((string) ($first->stream ?? ''));
                $linkId = (int) $first->id;
            }
        }

        return [
            'exam_id' => $examId,
            'standard_link_id' => $linkId,
            'class' => $class,
            'stream' => $stream,
            'when' => $request->input('when', 'now') === 'schedule' ? 'schedule' : 'now',
            'scheduled_for' => (string) $request->input('scheduled_for', ''),
            'timezone' => (string) $request->input('timezone', 'Africa/Kampala'),
            'whatsapp_send' => $request->boolean('whatsapp_send'),
            'pilot' => old('pilot', $request->input('pilot', 'class')) === 'chosen' ? 'chosen' : 'class',
            'pilot_learners' => array_map('intval', (array) old('pilot_learners', $request->input('pilot_learners', []))),
            'pilot_parents' => array_map('strval', (array) old('pilot_parents', $request->input('pilot_parents', []))),
        ];
    }

    /**
     * One line per chosen person. A person who is in any selected class keeps that line.
     *
     * @param  array<int, int>|null  $targets
     * @param  list<array{student_id:int, parent_id:int|null}>  $recipients
     * @return list<array{learner:string, parent:string, number:string, message:string, told:bool, reason:?string}>
     */
    private function pilotLines(User $user, int $examId, ?array $targets, array $recipients, bool $whatsappSend): array
    {
        $scopes = $targets === null ? [null] : $targets;
        $lines = [];
        foreach ($scopes as $linkId) {
            foreach ($this->releases->pilotPreview($user, $examId, $linkId, $recipients, $whatsappSend) as $line) {
                $key = $line['learner']."\0".$line['parent'];
                $kept = $lines[$key] ?? null;
                if ($kept === null || ($kept['told'] === false && $line['told'] === true) || ($kept['reason'] === 'This learner is not in this class' && $line['reason'] !== 'This learner is not in this class')) {
                    $lines[$key] = $line;
                }
            }
        }

        return array_values($lines);
    }

    /** @param  array<string, mixed>|null  $exam */
    private function examLinks(Collection $links, ?array $exam): Collection
    {
        $ids = array_map('intval', (array) ($exam['link_ids'] ?? []));

        return $links->filter(fn ($link) => in_array((int) $link->id, $ids, true))->values();
    }

    private function filterLinks(Collection $links, string $class, string $stream): Collection
    {
        return $links->filter(function ($link) use ($class, $stream) {
            if ($class !== '' && trim((string) ($link->section?->name ?? '')) !== $class) {
                return false;
            }
            if ($stream !== '' && trim((string) ($link->stream ?? '')) !== $stream) {
                return false;
            }

            return true;
        })->values();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, int>|null
     */
    private function releaseTargets(User $user, array $data): ?array
    {
        if ($data['class'] === '' && $data['stream'] === '') {
            return $data['standard_link_id'] ? [$data['standard_link_id']] : null;
        }
        $links = $this->filterLinks(
            $this->examLinks($this->releases->links($user), $this->releases->exams($user)->firstWhere('id', $data['exam_id'])),
            $data['class'],
            $data['stream'],
        );
        if ($links->isEmpty()) {
            throw ValidationException::withMessages(['standard_link_id' => 'Choose a class that has marks for this exam.']);
        }

        return $links->map(fn ($link) => (int) $link->id)->all();
    }

    /** @param  array<int, int>|null  $targets */
    private function audience(Collection $links, string $class, string $stream, ?array $targets): string
    {
        if ($targets !== null && count($targets) === 1) {
            $link = $links->firstWhere('id', $targets[0]);
            if ($link) {
                return trim(trim((string) ($link->section?->name ?? '')) . ' ' . trim((string) ($link->stream ?? '')));
            }
        }
        if ($class !== '' && $stream !== '') {
            return trim($class . ' ' . $stream);
        }
        if ($class !== '') {
            return $class;
        }
        if ($stream !== '') {
            return 'stream ' . $stream;
        }

        return 'all classes';
    }

    /** @param  array<int, int>|null  $linkIds
     * @return array<int, array{subject_id:int, name:string, class_name:string, state:string, label:string}>
     */
    private function approvalsFor(User $user, int $examId, ?array $linkIds): array
    {
        if ($linkIds === null) {
            return $this->releases->subjectApprovals($user, $examId, null);
        }

        $rows = [];
        foreach ($linkIds as $id) {
            foreach ($this->releases->subjectApprovals($user, $examId, (int) $id) as $row) {
                $rows[$row['subject_id'].'|'.$row['class_name']] = $row;
            }
        }

        return array_values($rows);
    }

    /** @param  array<int, int>|null  $linkIds */
    private function sheetFor(User $user, int $examId, ?array $linkIds): array
    {
        if ($linkIds === null) {
            return $this->releases->combinedSheet($user, $examId, null);
        }
        $subjects = [];
        $groups = [];
        foreach ($linkIds as $id) {
            $part = $this->releases->combinedSheet($user, $examId, (int) $id);
            foreach ($part['subjects'] as $subject) {
                $subjects[$subject['key']] = $subject;
            }
            array_push($groups, ...$part['groups']);
        }

        return ['subjects' => array_values($subjects), 'groups' => $groups];
    }

    /**
     * Has this sitting already been released for what is being released now?
     *
     * $standardLinkIds null is a whole-school release: any earlier release of
     * this sitting, of any class, asks for a reason. A list is the streams the
     * screen resolved (picker, URL, or a change that reloaded the page). A
     * stream asks for a reason when that stream was already released, or when
     * the whole school was. Another stream of the same class does not. An
     * empty list is not a class. A release that failed is not a release.
     *
     * @param  array<int, int>|null  $standardLinkIds
     */
    private function needsReason(User $user, int $examId, ?array $standardLinkIds = null): bool
    {
        if ($standardLinkIds === []) {
            return false;
        }

        $anchor = Exam::query()->where('school_id', $user->school_id)->find($examId);
        if ($anchor === null) {
            return false;
        }

        $released = MarksRelease::query()
            ->where('school_id', $user->school_id)
            ->where('status', MarksRelease::STATUS_RELEASED)
            ->whereHas('exam', fn ($q) => $q
                ->where('school_id', $user->school_id)
                ->where('exam_type_id', $anchor->exam_type_id)
                ->where('academic_term_id', $anchor->academic_term_id));

        if ($standardLinkIds === null) {
            return $released->exists();
        }

        return $released->where(function ($q) use ($standardLinkIds): void {
            $q->where('scope', 'school')
                ->orWhereIn('standard_link_id', $standardLinkIds);
        })->exists();
    }

    /**
     * Class names in this selection that already have a released sitting.
     * A whole-school release is named as such. An empty selection names nothing.
     *
     * @param  array<int, int>|null  $standardLinkIds
     * @return list<string>
     */
    private function releasedClassNames(User $user, int $examId, ?array $standardLinkIds): array
    {
        if ($examId <= 0 || $standardLinkIds === []) {
            return [];
        }

        $anchor = Exam::query()->where('school_id', $user->school_id)->find($examId);
        if ($anchor === null) {
            return [];
        }

        $rows = MarksRelease::query()
            ->with('standardLink.section')
            ->where('school_id', $user->school_id)
            ->where('status', MarksRelease::STATUS_RELEASED)
            ->whereHas('exam', fn ($q) => $q
                ->where('school_id', $user->school_id)
                ->where('exam_type_id', $anchor->exam_type_id)
                ->where('academic_term_id', $anchor->academic_term_id))
            ->get();

        $names = [];
        foreach ($rows as $row) {
            if ($row->scope === 'school') {
                $names[] = 'The whole school';

                continue;
            }
            if ($standardLinkIds !== null && ! in_array((int) $row->standard_link_id, $standardLinkIds, true)) {
                continue;
            }
            $section = trim((string) ($row->standardLink?->section?->name ?? ''));
            $stream = trim((string) ($row->standardLink?->stream ?? ''));
            $label = trim($section.' '.$stream);
            if ($label !== '') {
                $names[] = $label;
            }
        }

        $names = array_values(array_unique($names));
        $whole = in_array('The whole school', $names, true);
        $classes = array_values(array_filter($names, fn (string $name) => $name !== 'The whole school'));
        $classes = ClassLevelOrder::sort(collect($classes), fn (string $name) => $name)->all();

        return $whole ? array_merge(['The whole school'], $classes) : $classes;
    }

    /**
     * Released rows for this sitting, newest first. A class teacher only sees their own classes.
     *
     * @return Collection<int, MarksRelease>
     */
    private function releaseHistory(User $user, int $examId): Collection
    {
        if ($examId <= 0) {
            return collect();
        }

        $anchor = Exam::query()->where('school_id', $user->school_id)->find($examId);
        if ($anchor === null) {
            return collect();
        }

        $linkIds = $this->releases->links($user)->pluck('id')->all();

        return MarksRelease::query()
            ->with(['exam.examType', 'exam.academicTerm', 'standardLink.section'])
            ->where('school_id', $user->school_id)
            ->where('status', MarksRelease::STATUS_RELEASED)
            ->whereHas('exam', fn ($query) => $query
                ->where('school_id', $user->school_id)
                ->where('exam_type_id', $anchor->exam_type_id)
                ->where('academic_term_id', $anchor->academic_term_id))
            ->when(! $this->releases->isSchoolAdmin($user), fn ($query) => $query->where('scope', 'class')->whereIn('standard_link_id', $linkIds))
            ->orderByDesc('released_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get();
    }

    /**
     * @param  Collection<int, mixed>  $ids
     * @return Collection<int|string, string>
     */
    private function releaserNames(User $user, $ids): Collection
    {
        $idList = collect($ids)->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
        if ($idList === []) {
            return collect();
        }

        return User::query()
            ->where('school_id', $user->school_id)
            ->whereIn('id', $idList)
            ->pluck('name', 'id');
    }

    /**
     * @param  Collection<int, MarksRelease>  $history
     * @param  array<int, int>|null  $targets
     * @param  Collection<int|string, string>  $names
     * @return array{at:mixed, timezone:string, name:string, release_id:int}|null
     */
    private function lockFromHistory(Collection $history, ?array $targets, Collection $names): ?array
    {
        if ($targets === []) {
            return null;
        }

        $match = $history->first(function (MarksRelease $release) use ($targets) {
            if ($release->released_at === null) {
                return false;
            }
            if ($targets === null || $release->scope === 'school') {
                return true;
            }

            return in_array((int) $release->standard_link_id, $targets, true);
        });
        if ($match === null) {
            return null;
        }

        return [
            'at' => $match->released_at,
            'timezone' => $match->timezone ?: 'Africa/Kampala',
            'name' => (string) ($names[(int) $match->created_by] ?? 'Unknown'),
            'release_id' => (int) $match->id,
        ];
    }

    /** @param  list<string>  $names */
    private function releaseReasonPrompt(array $names): string
    {
        if ($names === []) {
            return 'Why release this sitting again?';
        }

        $list = count($names) === 1
            ? $names[0]
            : implode(', ', array_slice($names, 0, -1)).' and '.$names[array_key_last($names)];
        $verb = count($names) === 1 ? 'was' : 'were';

        return $list.' '.$verb.' already released. Why release this sitting again?';
    }

    /** @return array{area:string, layout:string} */
    private function shared(Request $request): array
    {
        $area = $this->area($request);

        return ['area' => $area, 'layout' => $area === 'teacher' ? 'layouts.teacher.layout' : 'layouts.admin.layout'];
    }
}
