<?php

namespace App\Services\Marks;

use App\Models\Academics\Exam;
use App\Models\Academics\ExamMarksSubmission;
use App\Models\Academics\Marks;
use App\Models\User;
use App\Services\Academics\BaseClassExamRoster;
use App\Support\DisplayName;

/**
 * Everything the marks entry sheet shows on first paint (Ledger handoff, section 3): the learners with
 * their stored marks and row states, the counts from MarkSheetCount, the banner and footer for the state
 * the sheet is in, the compact exam set tabs, and whether the sheet is locked. The values a teacher types
 * are read here too (normalise), so the page and the per-mark save agree on what a mark is.
 *
 * A stored value is a string: '' (not entered), '-' (no mark: a dash saved on purpose, stored as an
 * absent row) or the mark ('88', '72.5').
 */
class MarkEntrySheet
{
    public const NO_MARK = '-';

    public function __construct(
        private ExamMarkWriter $writer,
        private BaseClassExamRoster $roster,
    ) {}

    /**
     * @return array{value: string, error: ?string, message: ?string}
     */
    public function normalise(Exam $exam, string $raw): array
    {
        $text = trim($raw);
        if ($text === '') {
            return ['value' => '', 'error' => null, 'message' => null];
        }
        if (in_array($text, ['-', '–', '—'], true) || $this->writer->isAbsent($text)) {
            return ['value' => self::NO_MARK, 'error' => null, 'message' => null];
        }
        if (! is_numeric($text) || (float) $text < 0) {
            return ['value' => $text, 'error' => 'not_a_mark', 'message' => 'Type a mark from 0 to 100, or choose No mark.'];
        }
        if ($this->writer->exceedsMaximum($exam, $text)) {
            return ['value' => $text, 'error' => 'above_100', 'message' => 'Marks are out of 100.'];
        }

        return ['value' => self::print((float) $text), 'error' => null, 'message' => null];
    }

    public function storedValue(Exam $exam, int $studentId): string
    {
        $row = Marks::query()
            ->where('school_id', $exam->school_id)
            ->where('exam_id', $exam->id)
            ->where('subject_id', $exam->subject_id)
            ->where('student_id', $studentId)
            ->first();

        return $row ? self::valueOf($row) : '';
    }

    public static function valueOf(Marks $row): string
    {
        if ($row->isAbsent()) {
            return self::NO_MARK;
        }

        return $row->marks === null ? '' : self::print((float) $row->marks);
    }

    public function stateOf(string $value): string
    {
        if ($value === '') {
            return MarkSheetCount::NOT_ENTERED;
        }
        if ($value === self::NO_MARK) {
            return MarkSheetCount::NO_MARK;
        }

        return is_numeric($value) && (float) $value > 100 ? MarkSheetCount::ABOVE_100 : MarkSheetCount::SAVED;
    }

    /** How a stored value reads in a sentence or the history list. */
    public static function label(string $value): string
    {
        return match ($value) {
            '' => 'Not entered',
            self::NO_MARK => 'No mark',
            default => $value,
        };
    }

    private static function print(float $mark): string
    {
        $text = rtrim(rtrim(number_format($mark, 2, '.', ''), '0'), '.');

        return $text === '' ? '0' : $text;
    }

    /**
     * @return array<string, mixed>
     */
    public function build(Exam $exam, User $viewer, ?int $streamId): array
    {
        $exam->loadMissing('academicTerm', 'section.classTeacher', 'subject', 'teacher', 'standard', 'examType');
        $students = $this->roster->students($exam, $viewer, $streamId);

        $stored = Marks::query()
            ->where('exam_id', $exam->id)
            ->where('subject_id', $exam->subject_id)
            ->where('school_id', $exam->school_id)
            ->whereIn('student_id', $students->pluck('id'))
            ->get()
            ->keyBy(fn (Marks $row) => (int) $row->student_id);

        $rows = [];
        $n = 0;
        foreach ($students as $student) {
            $value = isset($stored[(int) $student->id]) ? self::valueOf($stored[(int) $student->id]) : '';
            $name = DisplayName::proper(trim(($student->userprofile->firstname ?? '').' '.($student->userprofile->lastname ?? '')));
            if ($name === '') {
                $name = DisplayName::proper((string) $student->name);
            }
            $rows[] = [
                'id' => (int) $student->id,
                'number' => ++$n,
                'name' => $name,
                'kls' => trim((string) ($student->registration_number ?? '')),
                'stream' => (string) ($student->stream_label ?? ''),
                'value' => $value,
                'state' => $this->stateOf($value),
                'mark' => is_numeric($value) ? (float) $value : null,
            ];
        }

        $count = MarkSheetCount::count($rows);
        $submission = $this->submission($exam);
        $locked = $this->writer->writesAreRefused($exam);

        $next = self::nextStep($count, $rows);

        return [
            'rows' => $rows,
            'count' => $count,
            'nextStep' => $next['text'],
            'submitAllowed' => $next['canSubmit'],
            'aboveBanner' => self::aboveBanner($rows),
            'statusLine' => MarkSheetCount::statusLine($count),
            'figures' => MarkSheetCount::figures($count),
            'locked' => $locked,
            'lockedBanner' => $locked ? $this->lockedBanner($exam, $submission) : null,
            'lockedFooter' => $locked ? $this->lockedFooter($exam, $submission) : null,
            'badge' => $locked ? $this->badge($submission) : null,
            // The reason marks were sent back is for the teacher who entered them.
            'returnNotice' => $submission && $submission->isReturned() && (int) $viewer->id === (int) $exam->teacher_id
                ? trim((string) ($submission->rejection_reason ?: $submission->reopen_reason))
                : null,
            'tabs' => $this->tabs($exam),
            'subject' => DisplayName::proper((string) ($exam->subject?->name ?? '')),
            'classLabel' => trim((string) ($exam->section->name ?? $exam->standard->name ?? '')),
        ];
    }

    /**
     * The footer's next-step sentence for an open sheet (handoff copy), and whether Submit is allowed.
     *
     * @param  list<array{name: string, state: string, value: string}>  $rows
     * @return array{text: string, canSubmit: bool}
     */
    public static function nextStep(array $count, array $rows, bool $offline = false): array
    {
        $above = array_values(array_filter($rows, fn ($r) => $r['state'] === MarkSheetCount::ABOVE_100));
        if ($count['learners'] === 0) {
            return ['text' => 'No learners in this class yet.', 'canSubmit' => false];
        }
        if ($offline) {
            return ['text' => "Stay on this page. Submit when you're back online and every mark is saved.", 'canSubmit' => false];
        }
        if ($above !== []) {
            return ['text' => count($above) === 1
                ? 'Change '.$above[0]['name']."'s mark to 100 or less, then submit."
                : 'Change the marks above 100 to 100 or less, then submit.', 'canSubmit' => false];
        }
        if ($count['not_entered'] === $count['learners']) {
            return ['text' => 'Type the first mark. Each mark saves by itself.', 'canSubmit' => false];
        }
        if ($count['not_saved_yet'] > 0) {
            return ['text' => 'Wait for every mark to save, then submit.', 'canSubmit' => false];
        }
        if ($count['not_entered'] > 0) {
            return ['text' => 'Keep going. Marks left empty are sent as – and count as 0.', 'canSubmit' => true];
        }

        return ['text' => 'Every mark is saved. Submit them for approval.', 'canSubmit' => true];
    }

    /**
     * The error block for marks above 100 (handoff copy), or null.
     *
     * @param  list<array{name: string, state: string, value: string}>  $rows
     */
    public static function aboveBanner(array $rows): ?string
    {
        $above = array_values(array_filter($rows, fn ($r) => $r['state'] === MarkSheetCount::ABOVE_100));
        if ($above === []) {
            return null;
        }
        if (count($above) === 1) {
            return '1 mark is above 100. '.$above[0]['name']."'s mark is ".$above[0]['value'].'. Marks are out of 100.';
        }

        return count($above).' marks are above 100. Marks are out of 100.';
    }

    private function submission(Exam $exam): ?ExamMarksSubmission
    {
        return ExamMarksSubmission::query()
            ->where('school_id', $exam->school_id)
            ->where('exam_id', $exam->id)
            ->where('class_id', $exam->section_id)
            ->where('subject_id', $exam->subject_id)
            ->first();
    }

    /** Who decides on submitted marks: the class teacher when there is one, else the school admin. */
    private function decider(Exam $exam): string
    {
        $teacher = $exam->section?->classTeacher;
        if ($teacher && (int) $teacher->id !== (int) $exam->teacher_id) {
            return DisplayName::proper((string) $teacher->name);
        }

        return 'the school admin';
    }

    private function lockedBanner(Exam $exam, ?ExamMarksSubmission $submission): string
    {
        if ($submission && $submission->isApproved()) {
            return 'Approved'.($submission->approved_at ? ' on '.$submission->approved_at->timezone(config('app.timezone'))->format('j F \a\t H:i') : '').'. These marks are locked.';
        }
        $when = $submission?->submitted_at?->timezone(config('app.timezone'))->format('j F \a\t H:i');

        return ($when ? 'Submitted on '.$when.'. ' : 'Submitted. ').'Locked until '.$this->decider($exam).' decides.';
    }

    private function lockedFooter(Exam $exam, ?ExamMarksSubmission $submission): string
    {
        if ($submission && $submission->isApproved()) {
            return 'Nothing to do now. These marks are approved.';
        }

        return 'Nothing to do now. '.ucfirst($this->decider($exam)).' will approve these marks or send them back.';
    }

    private function badge(?ExamMarksSubmission $submission): string
    {
        return $submission && $submission->isApproved() ? 'Approved' : 'Waiting for approval';
    }

    /**
     * The compact exam set tabs: this subject and class in each exam set of the same term.
     *
     * @return list<array{label: string, state: string, current: bool, url: ?string, locked: bool}>
     */
    private function tabs(Exam $exam): array
    {
        $siblings = Exam::query()
            ->where('school_id', $exam->school_id)
            ->where('section_id', $exam->section_id)
            ->where('subject_id', $exam->subject_id)
            ->where('academic_term_id', $exam->academic_term_id)
            ->with('examType')
            ->orderBy('exam_type_id')
            ->orderBy('id')
            ->get();

        if ($siblings->count() < 2) {
            return [];
        }

        $submissions = ExamMarksSubmission::query()
            ->where('school_id', $exam->school_id)
            ->whereIn('exam_id', $siblings->pluck('id'))
            ->where('class_id', $exam->section_id)
            ->where('subject_id', $exam->subject_id)
            ->get()
            ->keyBy('exam_id');

        $tabs = [];
        foreach ($siblings as $sibling) {
            $row = $submissions->get($sibling->id);
            $hasMarks = Marks::query()->where('exam_id', $sibling->id)->where('school_id', $exam->school_id)
                ->where(fn ($q) => $q->whereNotNull('marks')->orWhere('absent', true))->exists();
            $state = match (true) {
                $row && $row->isApproved() => 'Approved',
                $row && ($row->status === 'submitted' || $row->isLocked()) => 'Submitted',
                $hasMarks || ($row && $row->isReturned()) => 'Open',
                default => 'Not started',
            };
            $tabs[] = [
                'label' => (string) ($sibling->examType->name ?? $sibling->name ?? 'Exam'),
                'state' => $state,
                'current' => (int) $sibling->id === (int) $exam->id,
                'url' => route('teacher.exam.marks.enter', $sibling),
                'locked' => in_array($state, ['Approved', 'Submitted'], true),
            ];
        }

        return $tabs;
    }
}
