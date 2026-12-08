<?php

namespace App\Services\Dashboard;

use App\Helpers\SiteHelper;
use App\Models\AcademicTerm;
use App\Models\Academics\Exam;
use App\Models\Academics\ExamMarksSubmission;
use App\Models\Academics\Marks;
use App\Models\Academics\ExamType;
use App\Models\StandardLink;
use App\Models\User;
use App\Services\Results\ResultsPolicy;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * The head teacher and school admin dashboard figures (Ledger handoff, section 9). One subject result is
 * one subject in one stream for the term's latest sitting. Each is in exactly one of four groups:
 * approved, waiting for approval (submitted, not yet approved), being entered (marks saved, not
 * submitted) and no results yet. The figures read the same submissions and marks as the Approvals list
 * and the marks sheet, so a dashboard number always equals theirs.
 */
final class SchoolDashboardFigures
{
    public const APPROVED = 'approved';

    public const WAITING = 'waiting';

    public const ENTERING = 'entering';

    public const NONE = 'none';

    /** The pass line for the "learners averaging below 55" chart (grade P7 or lower). */
    public const LOW_AVERAGE = 55;

    /**
     * @return array{
     *   term: ?AcademicTerm, sitting: ?ExamType, subLine: string,
     *   learners: int, streams: int,
     *   results: array{approved: int, waiting: int, entering: int, none: int, total: int},
     *   oldestWaiting: ?array{subject: string, stream: string, since: ?CarbonInterface},
     *   noClassTeacher: list<array{stream: string, learners: int}>,
     *   noResultStreams: list<string>,
     *   lowAverages: list<array{stream: string, count: int}>,
     *   parentsWithoutPhone: int,
     * }
     */
    public function forSchool(int $schoolId, ?CarbonInterface $today = null): array
    {
        $today ??= now();
        $year = SiteHelper::getAcademicYear($schoolId);
        $term = $year ? $this->currentTerm($schoolId, (int) $year->id, $today) : null;
        $links = StandardLink::query()
            ->where('school_id', $schoolId)
            ->when($year, fn ($q) => $q->where('academic_year_id', $year->id))
            ->get();
        $sectionNames = $links->mapWithKeys(fn (StandardLink $l) => [(int) $l->section_id => (string) ($l->section?->name ?? 'Stream')]);

        $learnerRows = $this->learnersByStream($schoolId, $links);
        $sitting = $term ? $this->latestSitting($schoolId, $term) : null;
        $exams = ($term && $sitting) ? $this->sittingExams($schoolId, (int) $term->id, (int) $sitting->id) : collect();
        $statuses = $this->statuses($schoolId, $exams);

        $results = [self::APPROVED => 0, self::WAITING => 0, self::ENTERING => 0, self::NONE => 0];
        foreach ($statuses as $status) {
            $results[$status]++;
        }
        $results['total'] = count($statuses);

        $noResultStreams = $exams->groupBy('section_id')
            ->filter(fn (Collection $sectionExams) => $sectionExams->every(fn (Exam $e) => ($statuses[$e->id] ?? self::NONE) === self::NONE))
            ->keys()
            ->map(fn ($id) => $sectionNames[(int) $id] ?? 'Stream')
            ->values()
            ->all();

        $subLine = implode(' · ', array_values(array_filter([
            $today->format('l j F Y'),
            $term ? trim($term->name.' '.($year->name ?? '')) : null,
            $sitting?->name,
        ])));

        return [
            'term' => $term,
            'sitting' => $sitting,
            'subLine' => $subLine,
            'learners' => array_sum($learnerRows),
            'streams' => $links->count(),
            'results' => $results,
            'oldestWaiting' => $this->oldestWaiting($schoolId, $exams, $sectionNames),
            'noClassTeacher' => $links->filter(fn (StandardLink $l) => empty($l->class_teacher_id))
                ->map(fn (StandardLink $l) => ['stream' => $sectionNames[(int) $l->section_id] ?? 'Stream', 'learners' => (int) ($learnerRows[(int) $l->id] ?? 0)])
                ->values()->all(),
            'noResultStreams' => $noResultStreams,
            'lowAverages' => $this->lowAverages($schoolId, $exams, $statuses, $sectionNames, $links),
            'parentsWithoutPhone' => $this->parentsWithoutPhone($schoolId),
        ];
    }

    private function currentTerm(int $schoolId, int $yearId, CarbonInterface $today): ?AcademicTerm
    {
        return AcademicTerm::query()->where('school_id', $schoolId)->where('academic_year_id', $yearId)
            ->where('status', 'current')->orderByDesc('id')->first()
            ?? AcademicTerm::query()->where('school_id', $schoolId)->where('academic_year_id', $yearId)
                ->whereDate('starts_on', '<=', $today->toDateString())->whereDate('ends_on', '>=', $today->toDateString())
                ->orderByDesc('id')->first();
    }

    /** The term's latest sitting that has exams: the last in the term's sitting order. */
    private function latestSitting(int $schoolId, AcademicTerm $term): ?ExamType
    {
        $sittings = app(\App\Services\Marks\TermSittings::class)->inOrder($schoolId, $term, null);

        return $sittings === [] ? null : end($sittings);
    }

    /** @return Collection<int, Exam> One exam per subject per stream. */
    private function sittingExams(int $schoolId, int $termId, int $typeId): Collection
    {
        return Exam::query()
            ->where('school_id', $schoolId)
            ->where('academic_term_id', $termId)
            ->where('exam_type_id', $typeId)
            ->whereNull('deleted_at')
            ->whereNotNull('subject_id')
            ->with('subject:id,name')
            ->get(['id', 'section_id', 'subject_id', 'teacher_id']);
    }

    /** @return array<int, string> exam id => status */
    private function statuses(int $schoolId, Collection $exams): array
    {
        if ($exams->isEmpty()) {
            return [];
        }
        $ids = $exams->pluck('id')->all();
        $submissions = ExamMarksSubmission::query()->where('school_id', $schoolId)->whereIn('exam_id', $ids)
            ->get(['exam_id', 'status', 'approval_status'])->groupBy('exam_id');
        $withMarks = Marks::query()->where('school_id', $schoolId)->whereIn('exam_id', $ids)
            ->distinct()->pluck('exam_id')->map(fn ($id) => (int) $id)->flip();

        $out = [];
        foreach ($exams as $exam) {
            $rows = $submissions->get($exam->id, collect());
            if ($rows->contains(fn ($s) => $s->approval_status === 'approved')) {
                $out[$exam->id] = self::APPROVED;
            } elseif ($rows->contains(fn ($s) => in_array($s->status, ['submitted', 'locked'], true) && in_array($s->approval_status, ['pending', null], true))) {
                $out[$exam->id] = self::WAITING;
            } elseif (isset($withMarks[(int) $exam->id])) {
                $out[$exam->id] = self::ENTERING;
            } else {
                $out[$exam->id] = self::NONE;
            }
        }

        return $out;
    }

    /** @return array<int, int> standards_link id => active learners */
    private function learnersByStream(int $schoolId, Collection $links): array
    {
        if ($links->isEmpty()) {
            return [];
        }

        return \App\Models\StudentAcademic::query()
            ->where('student_academics.school_id', $schoolId)
            ->whereIn('standardLink_id', $links->pluck('id')->all())
            ->join('users', 'users.id', '=', 'student_academics.user_id')
            ->where('users.status', 'active')
            ->where('users.usergroup_id', 6)
            ->selectRaw('standardLink_id, count(distinct student_academics.user_id) as n')
            ->groupBy('standardLink_id')
            ->pluck('n', 'standardLink_id')
            ->map(fn ($n) => (int) $n)
            ->all();
    }

    private function oldestWaiting(int $schoolId, Collection $exams, Collection $sectionNames): ?array
    {
        if ($exams->isEmpty()) {
            return null;
        }
        $row = ExamMarksSubmission::query()->where('school_id', $schoolId)
            ->whereIn('exam_id', $exams->pluck('id')->all())
            ->whereIn('status', ['submitted', 'locked'])
            ->where(fn ($q) => $q->where('approval_status', 'pending')->orWhereNull('approval_status'))
            ->orderBy('submitted_at')->orderBy('id')
            ->first();
        if ($row === null) {
            return null;
        }
        $exam = $exams->firstWhere('id', $row->exam_id);

        return [
            'subject' => (string) ($exam?->subject?->name ?? 'A subject'),
            'stream' => (string) ($sectionNames[(int) $row->class_id] ?? 'Stream'),
            'since' => $row->submitted_at,
        ];
    }

    /**
     * Streams ranked by learners whose average over the sitting's approved subjects is below 55. A dash
     * or a missing mark counts as 0; subjects not approved yet do not count.
     *
     * @return list<array{stream: string, count: int}>
     */
    private function lowAverages(int $schoolId, Collection $exams, array $statuses, Collection $sectionNames, Collection $links): array
    {
        $approved = $exams->filter(fn (Exam $e) => ($statuses[$e->id] ?? null) === self::APPROVED);
        if ($approved->isEmpty()) {
            return [];
        }
        $linkBySection = $links->keyBy(fn (StandardLink $l) => (int) $l->section_id);
        $rows = [];
        foreach ($approved->groupBy('section_id') as $sectionId => $sectionExams) {
            $subjects = $sectionExams->count();
            // Every active learner in the stream starts at 0, so a learner with no marks row counts too.
            $totals = array_fill_keys($this->streamLearnerIds($schoolId, $linkBySection->get((int) $sectionId)), 0.0);
            $marks = Marks::query()->where('school_id', $schoolId)->whereIn('exam_id', $sectionExams->pluck('id')->all())
                ->whereIn('student_id', array_keys($totals))
                ->get(['student_id', 'marks']);
            foreach ($marks as $mark) {
                $totals[(int) $mark->student_id] += is_numeric($mark->marks) ? (float) $mark->marks : 0;
            }
            $low = 0;
            foreach ($totals as $total) {
                if (ResultsPolicy::roundTo($total / $subjects) < self::LOW_AVERAGE) {
                    $low++;
                }
            }
            $rows[] = ['stream' => (string) ($sectionNames[(int) $sectionId] ?? 'Stream'), 'count' => $low];
        }
        usort($rows, fn ($a, $b) => [$b['count'], $a['stream']] <=> [$a['count'], $b['stream']]);

        return $rows;
    }

    /** @return list<int> active learners in one stream */
    private function streamLearnerIds(int $schoolId, ?StandardLink $link): array
    {
        if ($link === null) {
            return [];
        }

        return \App\Models\StudentAcademic::query()
            ->where('student_academics.school_id', $schoolId)
            ->where('standardLink_id', $link->id)
            ->join('users', 'users.id', '=', 'student_academics.user_id')
            ->where('users.status', 'active')
            ->where('users.usergroup_id', 6)
            ->distinct()
            ->pluck('student_academics.user_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function parentsWithoutPhone(int $schoolId): int
    {
        return User::query()->where('school_id', $schoolId)->where('usergroup_id', 7)->where('status', 'active')
            ->where(fn ($q) => $q->whereNull('mobile_no')->orWhere('mobile_no', ''))
            ->count();
    }
}
