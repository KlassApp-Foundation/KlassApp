<?php

namespace App\Http\Controllers\Teacher;

use App\Events\MarksUpdated;
use App\Exceptions\MarksLockedException;
use App\Http\Controllers\Controller;
use App\Models\Academics\Exam;
use App\Models\Academics\ExamMarksSubmission;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\Academics\BaseClassExamRoster;
use App\Services\ExamAuthorization;
use App\Services\Marks\ExamMarkWriter;
use App\Services\Marks\MarkEntrySheet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * One learner's mark on the marks entry sheet: each mark saves by itself (Ledger handoff, section 3).
 *
 * The browser sends the mark and the value it last saw from the server ("base"). If the stored mark is
 * neither of them, another device or session changed it in the meantime: nothing is written and the
 * answer is 409 with both marks, so the row can show the two and the teacher chooses which to keep
 * (decision D14: nothing is overwritten silently). Keeping one's own mark sends it again with the stored
 * mark as the new base. Every change is written to the marks activity log for "See history".
 */
class MarkEntryController extends Controller
{
    /** Routine entry tells school admins at most this often per exam (a correction after a reopen always does). */
    private const ROUTINE_NOTICE_SECONDS = 1800;

    public function __construct(
        private ExamMarkWriter $writer,
        private MarkEntrySheet $sheet,
        private BaseClassExamRoster $roster,
        private ExamAuthorization $examAuthorization,
    ) {}

    public function save(Request $request, Exam $exam, int $student): JsonResponse
    {
        $actor = $this->actor();
        $this->sameSchool($actor, $exam);
        $this->authorizeEntry($actor, $exam);

        $raw = (string) $request->input('mark', '');
        $next = $this->sheet->normalise($exam, $raw);
        if ($next['error'] !== null) {
            return response()->json(['error' => $next['error'], 'message' => $next['message']], 422);
        }

        $current = $this->sheet->storedValue($exam, $student);
        $hasBase = $request->has('base');
        $base = $hasBase ? $this->sheet->normalise($exam, (string) $request->input('base', ''))['value'] : null;

        if ($next['value'] === $current) {
            return response()->json(['value' => $current, 'state' => $this->sheet->stateOf($current)]);
        }

        if ($hasBase && $base !== $current) {
            $last = $this->lastChange($exam, $student);

            return response()->json([
                'conflict' => true,
                'mine' => $next['value'],
                'stored' => $current,
                'stored_state' => $this->sheet->stateOf($current),
                'changed_by' => $last['who'] ?? null,
                'changed_at' => $last['when'] ?? null,
            ], 409);
        }

        try {
            if ($next['value'] === '') {
                $this->writer->clear($actor, $exam, $student);
            } else {
                $this->writer->save($actor, $exam, $student, $next['value'] === MarkEntrySheet::NO_MARK ? 'ABS' : $next['value']);
            }
        } catch (MarksLockedException $e) {
            return response()->json(['error' => 'locked', 'message' => $e->getMessage()], 423);
        }

        activity()
            ->performedOn($exam)
            ->causedBy($actor)
            ->withProperties([
                'school_id' => (int) $exam->school_id,
                'exam_id' => (int) $exam->id,
                'subject_id' => (int) $exam->subject_id,
                'student_id' => $student,
                'from' => $current,
                'to' => $next['value'],
            ])
            ->useLog('marks')
            ->log('mark.saved');

        $this->tellAdmins($exam, $actor);

        return response()->json(['value' => $next['value'], 'state' => $this->sheet->stateOf($next['value'])]);
    }

    public function history(Exam $exam, int $student): JsonResponse
    {
        $actor = $this->actor();
        $this->sameSchool($actor, $exam);
        $this->authorizeView($actor, $exam);
        $this->roster->assertStudentAllowed($actor, $exam, $student);

        $entries = ActivityLog::query()
            ->where('log_name', 'marks')
            ->where('description', 'mark.saved')
            ->where('subject_type', $exam->getMorphClass())
            ->where('subject_id', $exam->id)
            ->where('properties->school_id', (int) $exam->school_id)
            ->where('properties->student_id', $student)
            ->latest('id')
            ->limit(20)
            ->get()
            ->map(fn (ActivityLog $a) => [
                'when' => $a->created_at?->timezone(config('app.timezone'))->format('j M Y, H:i'),
                'who' => $a->user?->name,
                'from' => MarkEntrySheet::label((string) ($a->properties['from'] ?? '')),
                'to' => MarkEntrySheet::label((string) ($a->properties['to'] ?? '')),
            ])
            ->values();

        return response()->json(['entries' => $entries]);
    }

    /** @return array{who: ?string, when: ?string}|null */
    private function lastChange(Exam $exam, int $student): ?array
    {
        $a = ActivityLog::query()
            ->where('log_name', 'marks')
            ->where('description', 'mark.saved')
            ->where('subject_type', $exam->getMorphClass())
            ->where('subject_id', $exam->id)
            ->where('properties->school_id', (int) $exam->school_id)
            ->where('properties->student_id', $student)
            ->latest('id')
            ->first();

        return $a ? ['who' => $a->user?->name, 'when' => $a->created_at?->timezone(config('app.timezone'))->format('H:i')] : null;
    }

    /**
     * School admins hear that marks changed (MarksUpdated also sends WhatsApp). The sheet saves every mark
     * by itself, so routine entry is announced once per exam per half hour, not once per learner; a
     * correction after a reopen is announced every time, as before.
     */
    private function tellAdmins(Exam $exam, User $actor): void
    {
        $afterReopen = ExamMarksSubmission::query()
            ->where('school_id', $exam->school_id)
            ->where('exam_id', $exam->id)
            ->where('class_id', $exam->section_id)
            ->where('subject_id', $exam->subject_id)
            ->where('status', 'reopened')
            ->exists();

        if (! $afterReopen && ! Cache::add('marks-updated-notice:'.$exam->school_id.':'.$exam->id, 1, self::ROUTINE_NOTICE_SECONDS)) {
            return;
        }

        try {
            event(new MarksUpdated($exam, $actor, null, $afterReopen, 1));
        } catch (\Throwable $e) {
            Log::warning("Failed to dispatch MarksUpdated: {$e->getMessage()}");
        }
    }

    private function actor(): User
    {
        $actor = Auth::user();
        if (! $actor instanceof User) {
            abort(403, 'Not Authorized');
        }

        return $actor;
    }

    /** Another school's exam does not exist for this teacher (rule 41). */
    private function sameSchool(User $actor, Exam $exam): void
    {
        if ((int) $exam->school_id !== (int) $actor->school_id) {
            abort(404);
        }
    }

    private function authorizeEntry(User $actor, Exam $exam): void
    {
        if ($this->roster->coversStreams($exam)) {
            $this->roster->assertCanEnter($actor, $exam);

            return;
        }
        $this->examAuthorization->authorizeOrAbort($actor, $exam, 'You are not authorized to enter marks for this exam.');
    }

    private function authorizeView(User $actor, Exam $exam): void
    {
        $this->authorizeEntry($actor, $exam);
    }
}
