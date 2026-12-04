<?php

namespace App\Services\Marks;

use App\Helpers\GradingHelper;
use App\Models\Academics\ExamMarksSubmission;
use App\Models\Academics\Exam;
use App\Models\User;
use App\Support\DisplayName;

/**
 * The class teacher's review of one submitted subject (Ledger handoff, section 5): the saved marks
 * read-only with their grades, the same counting rule as the marks sheet, and what is waiting.
 * Approving changes no figure: the rows and counts come from the marks sheet's own build.
 */
class MarkReviewSheet
{
    public function __construct(private MarkEntrySheet $sheet) {}

    /**
     * @return array<string, mixed>
     */
    public function build(Exam $exam, User $viewer): array
    {
        $exam->loadMissing('examType', 'academicTerm', 'section', 'subject', 'standard');
        $base = $this->sheet->build($exam, $viewer, null);
        $submission = $this->submission($exam);

        $rows = array_map(function (array $row) use ($exam) {
            $row['shown'] = match ($row['state']) {
                MarkSheetCount::NO_MARK => '–',
                MarkSheetCount::NOT_ENTERED => '–',
                default => $row['value'],
            };
            $row['grade'] = $row['mark'] !== null && $row['mark'] <= 100
                ? (GradingHelper::gradeForMark((int) round($row['mark']), (int) $exam->school_id, (int) $exam->standard_id) ?? '')
                : '';

            return $row;
        }, $base['rows']);

        $teacherName = DisplayName::proper((string) ($submission?->teacher?->name ?? $exam->teacher?->name ?? ''));
        $approved = $submission !== null && $submission->isApproved();
        $set = $this->setProgress($exam);
        $subject = $base['subject'] !== '' ? $base['subject'] : 'These marks';

        return [
            'rows' => $rows,
            'count' => $base['count'],
            'statusLine' => $base['statusLine'],
            'figures' => $base['figures'],
            'subject' => $subject,
            'classLabel' => $base['classLabel'],
            'context' => $this->context($exam, $submission, $base['classLabel'], $teacherName),
            'teacherName' => $teacherName !== '' ? $teacherName : 'the teacher',
            'submission' => $submission,
            'approved' => $approved,
            'reviewable' => $submission !== null && $submission->isApprovable(),
            'approvedBanner' => $approved ? $this->approvedBanner($subject, $submission, $teacherName, $set) : null,
            'approvedFooter' => self::approvedFooter($set['total']),
        ];
    }

    /** "P.7 · Mid Term Examination · submitted by … on 1 December at 10:42" */
    private function context(Exam $exam, ?ExamMarksSubmission $submission, string $classLabel, string $teacherName): string
    {
        $parts = array_filter([$classLabel, trim((string) ($exam->examType?->name ?? ''))]);
        $when = $submission?->submitted_at?->timezone(config('app.timezone'))->format('j F \a\t H:i');
        if ($when) {
            $parts[] = 'submitted'.($teacherName !== '' ? ' by '.$teacherName : '').' on '.$when;
        }

        return implode(' · ', $parts);
    }

    /**
     * @param  array{approved: int, total: int}  $set
     */
    private function approvedBanner(string $subject, ExamMarksSubmission $submission, string $teacherName, array $set): string
    {
        $when = $submission->approved_at?->timezone(config('app.timezone'))->format('j F \a\t H:i');
        $text = $subject.' approved'.($when ? ' on '.$when : '').'.';
        if ($teacherName !== '') {
            $text .= ' '.$teacherName.' has been told.';
        }
        if ($set['total'] > 0) {
            $text .= ' '.self::approvedCount($set['approved'], $set['total']);
        }

        return $text;
    }

    /**
     * Subjects of the same class, term and exam type, and how many of them are approved.
     *
     * @return array{approved: int, total: int}
     */
    private function setProgress(Exam $exam): array
    {
        $examIds = Exam::query()
            ->where('school_id', $exam->school_id)
            ->where('section_id', $exam->section_id)
            ->where('academic_year_id', $exam->academic_year_id)
            ->where('academic_term_id', $exam->academic_term_id)
            ->where('exam_type_id', $exam->exam_type_id)
            ->pluck('id');

        $approved = ExamMarksSubmission::query()
            ->where('school_id', $exam->school_id)
            ->whereIn('exam_id', $examIds)
            ->where('class_id', $exam->section_id)
            ->where('approval_status', 'approved')
            ->pluck('exam_id')
            ->unique()
            ->count();

        return ['approved' => $approved, 'total' => $examIds->count()];
    }

    private function submission(Exam $exam): ?ExamMarksSubmission
    {
        return ExamMarksSubmission::query()
            ->with('teacher')
            ->where('school_id', $exam->school_id)
            ->where('exam_id', $exam->id)
            ->where('class_id', $exam->section_id)
            ->where('subject_id', $exam->subject_id)
            ->first();
    }

    /** "1 of 4 subjects is approved." / "2 of 4 subjects are approved." / "1 of 1 subject is approved." */
    public static function approvedCount(int $approved, int $total): string
    {
        return $approved.' of '.$total.' '.($total === 1 ? 'subject' : 'subjects').' '.($approved === 1 ? 'is' : 'are').' approved.';
    }

    /** The footer once a subject is approved, worded for one, two or more subjects in the set. */
    public static function approvedFooter(int $total): string
    {
        return match (true) {
            $total <= 0 => 'Nothing to do now.',
            $total === 1 => 'Nothing to do now. Release the report cards when the subject is approved.',
            $total === 2 => 'Nothing to do now. Release the report cards when both subjects are approved.',
            default => 'Nothing to do now. Release the report cards when all '.self::words($total).' subjects are approved.',
        };
    }

    private static function words(int $n): string
    {
        $words = [1 => 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve'];

        return $words[$n] ?? (string) $n;
    }
}
