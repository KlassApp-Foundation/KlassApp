<?php

namespace App\Services\Results;

use App\Contracts\Results\DivisionRule;
use App\Contracts\Results\GradingScale;
use App\Models\AcademicTerm;
use App\Models\MarksRelease;
use App\Models\Academics\Exam;
use App\Models\Academics\ExamMarksSubmission;
use App\Models\Academics\Marks;
use App\Models\School;
use App\Models\Section;
use App\Models\StandardLink;
use App\Models\Promotion;
use App\Models\StudentAcademic;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Read-only grades, totals, positions and divisions for one class and term.
 *
 * Marks are grouped by exam type, term, class and subject. One exam row
 * per subject and one exam row carrying several subjects both work.
 * A policy may keep each non-contributing exam type as one sitting per
 * calendar month. Totals use the school's exam-type setting, or the
 * global flag when the school has not chosen. The letter is the scale.
 * This service does not decide whether a parent may see the sheet.
 */
final class ResultsService
{
    public function __construct(
        private readonly GradingScale $gradingScale,
        private readonly DivisionRule $divisionRule,
        private readonly ExamTypeContribution $examTypeContribution,
    ) {
    }

    public function sheet(ResultsQuery $query, ?ResultsPolicy $policy = null): ResultSheet
    {
        if ($policy === null) {
            $policy = app(\App\Services\Reports\ReportScoring::class)->displayPolicy(
                $query->schoolId,
                $query->sectionId,
                $query->academicTermId,
                $query->standardLinkId,
                false,
                $this->divisionRule,
            );
        }

        $term = AcademicTerm::query()
            ->where('id', $query->academicTermId)
            ->where('school_id', $query->schoolId)
            ->first();
        if ($term === null || ! $this->sectionBelongsToSchool($query) || ! $this->streamBelongsToClass($query)) {
            return ResultSheet::empty($query);
        }

        $exams = Exam::query()
            ->where('school_id', $query->schoolId)
            ->where('section_id', $query->sectionId)
            ->where('academic_term_id', $term->id)
            ->whereNull('deleted_at')
            ->when($query->examTypeId !== null, fn ($builder) => $builder->where('exam_type_id', $query->examTypeId))
            ->when($query->examTypeIds !== null, function ($builder) use ($query) {
                $ids = array_values(array_filter(
                    array_map(intval(...), $query->examTypeIds),
                    fn (int $id) => $id > 0,
                ));
                $builder->whereIn('exam_type_id', $ids === [] ? [0] : $ids);
            })
            ->with('examType')
            ->get();

        $school = School::query()->find($query->schoolId);
        $preferences = $school?->exam_type_preferences;
        // A released class keeps the mix stored on that release. A school
        // that has not saved one, and has no release yet, keeps each set's flag.
        $composer = app(ReportComposition::class);
        $releasedMix = $composer->forTermReport(
            $query->schoolId,
            $query->sectionId,
            (int) $term->id,
        );
        $schoolMix = $composer->resolved($school);
        $mixIsFromRelease = $releasedMix !== [] && $releasedMix !== $schoolMix;
        $composition = $releasedMix === [] ? null : $releasedMix;
        $typeMeta = $this->typeMeta($exams, $preferences, $composition);
        $marks = $this->marksFor($query->schoolId, $exams);
        $chosen = $this->choose($exams, $marks);
        $roster = $this->roster($query, (int) $term->academic_year_id, $exams);

        $mainTypeIds = $query->examTypeId !== null
            ? (isset($typeMeta[$query->examTypeId]) ? [$query->examTypeId] : [])
            : array_values(array_map(
                fn (array $type) => $type['id'],
                array_filter($typeMeta, fn (array $type) => $type['contributes'])
            ));

        // A set nobody has a mark or an absence for is not a result yet.
        // Other callers keep every exam type, including an empty one.
        $activeTypes = $policy->countMissingAsZero ? CountedExamTypes::typeIds($exams, $marks) : [];
        if ($policy->countMissingAsZero) {
            $mainTypeIds = array_values(array_filter(
                $mainTypeIds,
                fn ($typeId) => isset($activeTypes[(int) $typeId])
            ));
        }

        // Weights only apply on the term report: a weighted mean across the
        // contributing types that carry a weight; types without one keep the
        // latest-mark behaviour for the merge below.
        $weights = $query->examTypeId === null
            ? array_filter(array_map(
                fn (array $type) => $type['weight'],
                array_filter($typeMeta, fn (array $type) => $type['contributes'] && $type['weight'] !== null)
            ), fn ($weight) => $weight !== null)
            : [];
        if (count($weights) < 2) {
            $weights = [];
        }

        // A weighted set that has not been released must not leak into the
        // combined mark. The screen and the card name it and show no partial.
        $unreleasedWeightedSets = ($weights === [] || $mixIsFromRelease)
            ? []
            : $this->unreleasedWeightedNames($query, $typeMeta, $weights, $exams);
        $withholdCombined = $unreleasedWeightedSets !== [];
        if ($withholdCombined) {
            $weights = [];
        }

        $subjects = $this->subjectRows(
            $query->schoolId,
            $this->subjectIdsFor($exams, $marks, $mainTypeIds),
            $this->submissionLabels($query->schoolId, $exams, $mainTypeIds),
        );
        $students = $this->buildStudents($policy, $query->schoolId, $roster, $chosen, $mainTypeIds, $subjects, $weights, $withholdCombined, $query->countApprovedSubjects);
        $summary = $this->summary($subjects, $students);

        $sittings = [];
        foreach ($this->sittingPlans($exams, $policy->splitMidTermByMonth, $preferences, $term) as $plan) {
            if ($policy->countMissingAsZero && ! isset($activeTypes[$plan['typeId']])) {
                continue;
            }
            $bucketExams = $exams->whereIn('id', $plan['examIds'])->values();
            $bucketMarks = $marks->whereIn('exam_id', $plan['examIds'])->values();
            $bucketChosen = $this->choose($bucketExams, $bucketMarks);
            $sittingSubjects = $this->subjectRows(
                $query->schoolId,
                $this->subjectIdsFor($bucketExams, $bucketMarks, [$plan['typeId']]),
                $this->submissionLabels($query->schoolId, $bucketExams, [$plan['typeId']]),
            );
            $sittingStudents = $this->buildStudents(
                $policy,
                $query->schoolId,
                $roster,
                $bucketChosen,
                [$plan['typeId']],
                $sittingSubjects,
                [],
                false,
                $query->countApprovedSubjects && $query->studentId !== null,
            );
            $sittings[] = new ResultSitting(
                $plan['typeId'],
                $plan['name'],
                $plan['code'],
                $plan['contributes'],
                $sittingSubjects,
                $this->visible($sittingStudents, $query),
                $plan['periodKey'],
                $plan['periodLabel'],
            );
        }

        return new ResultSheet(
            $query->schoolId,
            $query->sectionId,
            $query->academicTermId,
            $query->standardLinkId,
            $query->examTypeId,
            $subjects,
            $this->visible($students, $query),
            $sittings,
            $summary,
            $unreleasedWeightedSets,
        );
    }

    private function sectionBelongsToSchool(ResultsQuery $query): bool
    {
        return Section::query()
            ->where('id', $query->sectionId)
            ->where('school_id', $query->schoolId)
            ->exists();
    }

    private function streamBelongsToClass(ResultsQuery $query): bool
    {
        if ($query->standardLinkId === null) {
            return true;
        }

        return StandardLink::query()
            ->where('id', $query->standardLinkId)
            ->where('school_id', $query->schoolId)
            ->where('section_id', $query->sectionId)
            ->exists();
    }

    /**
     * @param array<int|string, mixed>|null $preferences
     * @return array<int, array{id: int, name: string, code: string, contributes: bool}>
     */
    private function typeMeta(Collection $exams, ?array $preferences, ?array $composition = null): array
    {
        $composer = app(ReportComposition::class);
        $types = [];
        foreach ($exams as $exam) {
            $type = $exam->examType;
            if ($type === null) {
                continue;
            }
            $settings = $composition[(string) $type->id] ?? $composition[(int) $type->id] ?? [];
            $catalog = $this->examTypeContribution->contributes($type, $preferences);
            $contributes = ($composition === null || $composition === [])
                ? $catalog
                : $composer->countsToward($composition, (int) $type->id, $catalog);
            $types[(int) $type->id] = [
                'id' => (int) $type->id,
                'name' => (string) $type->name,
                'code' => (string) ($type->code ?? ''),
                'contributes' => $contributes,
                // A set that stands alone stays on the sheet. It is out of the total.
                'included' => true,
                'weight' => isset($settings['weight']) && is_numeric($settings['weight']) && (float) $settings['weight'] > 0
                    ? (float) $settings['weight']
                    : null,
            ];
        }
        ksort($types);

        return $types;
    }

    /**
     * One plan per exam type, unless the policy splits non-contributing
     * types by the calendar month of scheduled_at. An undated exam in that
     * mode stays its own sitting. Contributing types stay one sitting, and
     * the main total is unaffected.
     *
     * Columns follow the set's exam date, earliest first. A set with no date
     * goes last. The term's start date, then its id, breaks a tie. The earliest
     * exam id is only the last stable key when the date and the term are the same.
     *
     * @param array<int|string, mixed>|null $preferences
     * @return list<array{typeId: int, name: string, code: string, contributes: bool, periodKey: string, periodLabel: string, examIds: list<int>}>
     */
    private function sittingPlans(Collection $exams, bool $splitMidTermByMonth, ?array $preferences, AcademicTerm $term): array
    {
        $plans = [];
        foreach ($exams as $exam) {
            $type = $exam->examType;
            if ($type === null) {
                continue;
            }
            $contributes = $this->examTypeContribution->contributes($type, $preferences);
            $scheduled = $exam->scheduled_at;
            if ($splitMidTermByMonth && ! $contributes && $scheduled !== null) {
                $key = 'type:'.$type->id.'|month:'.$scheduled->format('Y-m');
                $periodKey = $scheduled->format('Y-m');
                $periodLabel = strtoupper($scheduled->format('F'));
            } elseif ($splitMidTermByMonth && ! $contributes) {
                $key = 'type:'.$type->id.'|exam:'.$exam->id;
                $periodKey = '';
                $periodLabel = '';
            } else {
                $key = 'type:'.$type->id;
                $periodKey = '';
                $periodLabel = '';
            }
            $stamp = $exam->scheduled_at?->getTimestamp();
            if (! isset($plans[$key])) {
                $plans[$key] = [
                    'typeId' => (int) $type->id,
                    'name' => (string) $type->name,
                    'code' => (string) ($type->code ?? ''),
                    'contributes' => $contributes,
                    'periodKey' => $periodKey,
                    'periodLabel' => $periodLabel,
                    'examIds' => [],
                    'sortAt' => $stamp ?? PHP_INT_MAX,
                    'sortTermStart' => $term->starts_on?->getTimestamp() ?? PHP_INT_MAX,
                    'sortTermId' => (int) $term->id,
                    'sortExamId' => (int) $exam->id,
                ];
            }
            $plans[$key]['examIds'][] = (int) $exam->id;
            $plans[$key]['sortExamId'] = min($plans[$key]['sortExamId'], (int) $exam->id);
            if ($stamp !== null && $stamp < $plans[$key]['sortAt']) {
                $plans[$key]['sortAt'] = $stamp;
            }
        }

        $list = array_values($plans);
        usort($list, function (array $left, array $right) {
            return [$left['sortAt'], $left['sortTermStart'], $left['sortTermId'], $left['sortExamId']]
                <=> [$right['sortAt'], $right['sortTermStart'], $right['sortTermId'], $right['sortExamId']];
        });

        return $list;
    }

    private function marksFor(int $schoolId, Collection $exams): Collection
    {
        $examIds = $exams->pluck('id');
        if ($examIds->isEmpty()) {
            return collect();
        }

        return Marks::query()
            ->where('school_id', $schoolId)
            ->whereIn('exam_id', $examIds)
            ->get();
    }

    /**
     * @return array<int, array<int, array<int, array{mark: float, grade: string, scheduled: int, examId: int}>>>
     */
    private function choose(Collection $exams, Collection $marks): array
    {
        $examsById = $exams->keyBy('id');
        $chosen = [];
        foreach ($marks as $mark) {
            $exam = $examsById->get($mark->exam_id);
            if ($exam === null || $exam->exam_type_id === null) {
                continue;
            }
            $label = strtoupper(trim((string) $mark->grade));
            $absent = (bool) ($mark->absent ?? false) || in_array($label, ['AB', 'ABS'], true);
            $candidate = [
                'mark' => ($absent || $mark->marks === null) ? null : (float) $mark->marks,
                'grade' => $absent ? 'AB' : trim((string) $mark->grade),
                'scheduled' => $exam->scheduled_at?->getTimestamp() ?? 0,
                'examId' => (int) $exam->id,
            ];
            $typeId = (int) $exam->exam_type_id;
            $studentId = (int) $mark->student_id;
            $subjectId = (int) $mark->subject_id;
            $current = $chosen[$typeId][$studentId][$subjectId] ?? null;
            if ($current === null || $this->isLater($candidate, $current)) {
                $chosen[$typeId][$studentId][$subjectId] = $candidate;
            }
        }

        return $chosen;
    }

    /**
     * @param array{mark: float, grade: string, scheduled: int, examId: int} $candidate
     * @param array{mark: float, grade: string, scheduled: int, examId: int} $current
     */
    private function isLater(array $candidate, array $current): bool
    {
        if ($candidate['scheduled'] !== $current['scheduled']) {
            return $candidate['scheduled'] > $current['scheduled'];
        }

        return $candidate['examId'] > $current['examId'];
    }

    /**
     * @param list<int> $typeIds
     * @return list<int>
     */
    private function subjectIdsFor(Collection $exams, Collection $marks, array $typeIds): array
    {
        $typeSet = array_fill_keys($typeIds, true);
        $examTypes = [];
        $ids = [];
        foreach ($exams as $exam) {
            $typeId = (int) $exam->exam_type_id;
            $examTypes[(int) $exam->id] = $typeId;
            if (! isset($typeSet[$typeId]) || ! $exam->subject_id) {
                continue;
            }
            $ids[(int) $exam->subject_id] = true;
        }
        foreach ($marks as $mark) {
            $typeId = $examTypes[(int) $mark->exam_id] ?? null;
            if ($typeId === null || ! isset($typeSet[$typeId])) {
                continue;
            }
            $ids[(int) $mark->subject_id] = true;
        }

        return array_keys($ids);
    }

    /**
     * @param list<int> $subjectIds
     * @param array<int, string> $submissionLabels
     * @return list<array{id: int, name: string, code: string, submission: string}>
     */
    private function subjectRows(int $schoolId, array $subjectIds, array $submissionLabels = []): array
    {
        if ($subjectIds === []) {
            return [];
        }

        return Subject::query()
            ->where('school_id', $schoolId)
            ->whereIn('id', $subjectIds)
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->map(fn (Subject $subject) => [
                'id' => (int) $subject->id,
                'name' => (string) $subject->name,
                'code' => (string) ($subject->code ?? ''),
                'submission' => $submissionLabels[(int) $subject->id] ?? 'Not started',
            ])
            ->all();
    }

    /**
     * One label per subject from the submission row for these exams.
     * A later row for the same subject replaces an earlier one.
     *
     * @param list<int> $typeIds
     * @return array<int, string>
     */
    private function submissionLabels(int $schoolId, Collection $exams, array $typeIds): array
    {
        if ($typeIds === []) {
            return [];
        }

        $typeSet = array_fill_keys($typeIds, true);
        $examIds = [];
        foreach ($exams as $exam) {
            if (isset($typeSet[(int) $exam->exam_type_id])) {
                $examIds[] = (int) $exam->id;
            }
        }
        if ($examIds === []) {
            return [];
        }

        $labels = [];
        $rows = ExamMarksSubmission::query()
            ->where('school_id', $schoolId)
            ->whereIn('exam_id', $examIds)
            ->orderBy('id')
            ->get();
        foreach ($rows as $row) {
            $labels[(int) $row->subject_id] = $row->reviewLabel();
        }

        return $labels;
    }

    /**
     * Learners enrolled in this class for the term's year, plus learners
     * who have a mark on this sitting or were promoted out of this class
     * and year, after an in-place promotion moved their academic row.
     *
     * @return Collection<int, array{user: User, linkId: int, standardId: int, stream: string}>
     */
    private function roster(ResultsQuery $query, int $academicYearId, Collection $exams): Collection
    {
        $current = StudentAcademic::query()
            ->where('school_id', $query->schoolId)
            ->where('academic_year_id', $academicYearId)
            ->whereHas('standardLink', function ($builder) use ($query) {
                $builder->where('school_id', $query->schoolId)
                    ->where('section_id', $query->sectionId);
            })
            ->whereHas('user', function ($builder) {
                $builder->where('status', 'active')->where('usergroup_id', 6);
            })
            ->with(['user', 'standardLink'])
            ->orderBy('user_id')
            ->orderBy('id')
            ->get()
            ->unique('user_id');

        $current = $this->withoutLateEnrolments($query, $current, $exams);

        $entries = [];
        foreach ($current as $academic) {
            $user = $academic->user;
            $link = $academic->standardLink;
            if ($user === null || $link === null) {
                continue;
            }
            $entries[(int) $user->id] = $this->rosterEntry(
                $user,
                (int) $link->id,
                (int) $link->standard_id,
                (string) ($link->stream ?? ''),
            );
        }

        $examIds = $exams->pluck('id')->filter()->values();
        if ($examIds->isEmpty()) {
            ksort($entries);

            return collect(array_values($entries));
        }

        // Learners promoted out of this class's year keep their place on its sittings even with no
        // mark (ClassPromotion records where each learner was): released results do not change.
        $promotedIds = Promotion::query()
            ->where('school_id', $query->schoolId)
            ->where('current_section_id', $query->sectionId)
            ->where('current_academic_year_id', $academicYearId)
            ->pluck('user_id');

        $sitterIds = Marks::query()
            ->where('school_id', $query->schoolId)
            ->whereIn('exam_id', $examIds)
            ->pluck('student_id')
            ->concat($promotedIds)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->reject(fn (int $id) => isset($entries[$id]))
            ->values();

        if ($sitterIds->isEmpty()) {
            ksort($entries);

            return collect(array_values($entries));
        }

        $users = User::query()
            ->where('school_id', $query->schoolId)
            ->where('status', 'active')
            ->where('usergroup_id', 6)
            ->whereIn('id', $sitterIds)
            ->get()
            ->keyBy('id');

        $links = StandardLink::query()
            ->where('school_id', $query->schoolId)
            ->where('section_id', $query->sectionId)
            ->orderBy('id')
            ->get();

        $academics = StudentAcademic::query()
            ->where('school_id', $query->schoolId)
            ->whereIn('user_id', $users->keys())
            ->with('standardLink')
            ->orderBy('id')
            ->get()
            ->groupBy('user_id');

        foreach ($users as $user) {
            $rows = $academics->get($user->id) ?? collect();
            $onClass = $rows->first(function ($row) use ($query) {
                $link = $row->standardLink;

                return $link !== null
                    && (int) $link->school_id === $query->schoolId
                    && (int) $link->section_id === $query->sectionId;
            });
            if ($onClass !== null && $onClass->standardLink !== null) {
                $link = $onClass->standardLink;
                $entries[(int) $user->id] = $this->rosterEntry(
                    $user,
                    (int) $link->id,
                    (int) $link->standard_id,
                    (string) ($link->stream ?? ''),
                );
                continue;
            }
            if ($links->count() === 1) {
                $link = $links->first();
                $entries[(int) $user->id] = $this->rosterEntry(
                    $user,
                    (int) $link->id,
                    (int) $link->standard_id,
                    (string) ($link->stream ?? ''),
                );
                continue;
            }
            $entries[(int) $user->id] = $this->rosterEntry(
                $user,
                0,
                (int) ($links->first()?->standard_id ?? 0),
                '',
            );
        }

        ksort($entries);

        return collect(array_values($entries));
    }

    /**
     * A sitting that was released keeps the learners it was released with: a learner enrolled in the
     * class after every sitting in view was released, with no mark on it, is left out, so their
     * "not entered (0)" does not change a released average or position. Enrolment is the learner's
     * academic row's created_at; released_at is the earliest release of each sitting for this class.
     *
     * @param  Collection<int, StudentAcademic>  $current
     * @return Collection<int, StudentAcademic>
     */
    private function withoutLateEnrolments(ResultsQuery $query, Collection $current, Collection $exams): Collection
    {
        $typeIds = $exams->pluck('exam_type_id')->filter()->map(fn ($id) => (int) $id)->unique()->values();
        if ($current->isEmpty() || $typeIds->isEmpty()) {
            return $current;
        }

        $releasedAt = [];
        $releases = MarksRelease::query()
            ->with(['standardLink', 'exam'])
            ->where('school_id', $query->schoolId)
            ->whereIn('status', [MarksRelease::STATUS_RELEASED, MarksRelease::STATUS_REOPENED])
            ->whereNotNull('released_at')
            ->whereHas('exam', fn ($sitting) => $sitting
                ->where('school_id', $query->schoolId)
                ->where('academic_term_id', $query->academicTermId)
                ->whereIn('exam_type_id', $typeIds->all()))
            ->get()
            ->filter(fn (MarksRelease $release) => $release->scope === 'school'
                || (int) ($release->standardLink?->section_id ?: $release->exam?->section_id) === $query->sectionId);
        foreach ($releases as $release) {
            $typeId = (int) $release->exam->exam_type_id;
            if (! isset($releasedAt[$typeId]) || $release->released_at->lessThan($releasedAt[$typeId])) {
                $releasedAt[$typeId] = $release->released_at;
            }
        }
        if (count($releasedAt) < $typeIds->count()) {
            return $current; // a sitting in view is not released: everyone enrolled now belongs on it
        }

        $lastRelease = collect($releasedAt)->max();
        $marked = Marks::query()
            ->where('school_id', $query->schoolId)
            ->whereIn('exam_id', $exams->pluck('id')->filter()->all())
            ->pluck('student_id')
            ->map(fn ($id) => (int) $id)
            ->flip();

        return $current->reject(fn (StudentAcademic $academic) => ! $marked->has((int) $academic->user_id)
            && $academic->created_at !== null
            && $academic->created_at->greaterThan($lastRelease))->values();
    }

    /**
     * @return array{user: User, linkId: int, standardId: int, stream: string}
     */
    private function rosterEntry(User $user, int $linkId, int $standardId, string $stream): array
    {
        return [
            'user' => $user,
            'linkId' => $linkId,
            'standardId' => $standardId,
            'stream' => $stream,
        ];
    }

    /**
     * @param array<int, array<int, array<int, array{mark: float, grade: string, scheduled: int, examId: int}>>> $chosen
     * @param list<int> $typeIds
     * @param list<array{id: int, name: string, code: string, submission: string}> $subjects
     * @return list<ResultStudent>
     */
    private function buildStudents(ResultsPolicy $policy, int $schoolId, Collection $roster, array $chosen, array $typeIds, array $subjects, array $weights = [], bool $withholdCombined = false, bool $countApprovedSubjects = false): array
    {
        $divisionSubjectIds = [];
        foreach ($subjects as $subject) {
            if ($this->countsInDivision((string) ($subject['name'] ?? ''))) {
                $divisionSubjectIds[] = (int) $subject['id'];
            }
        }
        $drafts = [];
        foreach ($roster as $entry) {
            $user = $entry['user'];
            $studentId = (int) $user->id;
            $standardId = (int) $entry['standardId'];
            $cells = [];
            foreach ($subjects as $subject) {
                $subjectId = (int) $subject['id'];
                if ($withholdCombined) {
                    $cells[$subjectId] = new ResultCell($subjectId, null, null, null, ResultCell::WITHHELD);

                    continue;
                }
                $choice = $this->merged($chosen, $typeIds, $studentId, $subjectId, $weights, $policy->countMissingAsZero);
                $real = $this->cell($policy, $schoolId, $standardId, $subjectId, $choice);
                if ($countApprovedSubjects && ($subject['submission'] ?? '') !== 'Approved') {
                    $cells[$subjectId] = new ResultCell(
                        $subjectId,
                        null,
                        null,
                        null,
                        ResultCell::UNAPPROVED,
                        $real->namesIncompleteSet(),
                    );

                    continue;
                }
                $cells[$subjectId] = $real;
            }
            [$total, $counted, $average, $aggregate, $division, $displayTotal, $displayAverage] = $this->totals(
                $policy,
                $cells,
                $divisionSubjectIds,
            );
            $drafts[] = [
                'studentId' => $studentId,
                'name' => (string) $user->name,
                'linkId' => (int) $entry['linkId'],
                'stream' => (string) $entry['stream'],
                'standardId' => $standardId,
                'cells' => $cells,
                'total' => $total,
                'counted' => $counted,
                'average' => $average,
                'aggregate' => $aggregate,
                'division' => $division,
                'displayTotal' => $displayTotal,
                'displayAverage' => $displayAverage,
                'registrationNumber' => trim((string) ($user->registration_number ?? '')),
                'key' => $this->rankKey($policy, $total, $average, $aggregate),
            ];
        }

        $positions = $this->positions($policy, $drafts);
        $students = [];
        foreach ($drafts as $draft) {
            $id = $draft['studentId'];
            $students[] = new ResultStudent(
                $id,
                $draft['name'],
                $draft['linkId'],
                $draft['stream'],
                $draft['standardId'],
                $draft['cells'],
                $draft['total'],
                $draft['counted'],
                $draft['average'],
                $draft['aggregate'],
                $draft['division'],
                $positions['class'][$id]['position'],
                $positions['stream'][$id]['position'],
                $positions['class'][$id]['outOf'],
                $positions['stream'][$id]['outOf'],
                $draft['displayTotal'],
                $draft['displayAverage'],
                $draft['registrationNumber'],
            );
        }

        return $students;
    }

    /**
     * Weighted sets in this term that have no release. One unreleased exam
     * in the set is enough: the combined mark would be a partial.
     *
     * @param  array<int, array{id: int, name: string, code: string, contributes: bool}>  $typeMeta
     * @param  array<int, float>  $weights
     * @param  Collection<int, Exam>  $exams
     * @return list<string>
     */
    private function unreleasedWeightedNames(ResultsQuery $query, array $typeMeta, array $weights, Collection $exams): array
    {
        $names = [];
        foreach ($weights as $typeId => $weight) {
            $typeExams = $exams->where('exam_type_id', (int) $typeId);
            $name = (string) ($typeMeta[$typeId]['name'] ?? 'Exam');
            if ($typeExams->isEmpty()) {
                $names[] = $name;

                continue;
            }
            $releasedIds = MarksRelease::query()
                ->where('school_id', $query->schoolId)
                ->where('status', MarksRelease::STATUS_RELEASED)
                ->whereIn('exam_id', $typeExams->pluck('id'))
                ->pluck('exam_id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $missing = $typeExams->contains(fn ($exam) => ! in_array((int) $exam->id, $releasedIds, true));
            if ($missing) {
                $names[] = $name;
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * The sentence the screen and the card print when a weighted set is missing.
     *
     * @param  list<string>  $names
     */
    public function withheldSentence(array $names): string
    {
        if ($names === []) {
            return '';
        }
        $list = count($names) === 1
            ? $names[0]
            : implode(', ', array_slice($names, 0, -1)).' and '.$names[array_key_last($names)];
        $verb = count($names) === 1 ? 'has' : 'have';

        return $list.' '.$verb.' not been released. No combined mark is shown.';
    }

    /**
     * One merged mark per subject: the latest contributing mark, or a
     * weighted mean when the school's report composition configures weights
     * for at least two contributing types. A missing mark and an absence
     * count as 0 and stay in the denominator.
     *
     * @param array<int, array<int, array<int, array{mark: float, grade: string, scheduled: int, examId: int}>>> $chosen
     * @param list<int> $typeIds
     * @param array<int, float> $weights
     * @return array{mark: float, grade: string, scheduled: int, examId: int}|null
     */
    private function merged(array $chosen, array $typeIds, int $studentId, int $subjectId, array $weights = [], bool $countMissingAsZero = false): ?array
    {
        $best = null;
        foreach ($typeIds as $typeId) {
            $row = $chosen[$typeId][$studentId][$subjectId] ?? null;
            if ($row !== null && ($best === null || $this->isLater($row, $best))) {
                $best = $row;
            }
        }

        if ($weights === []) {
            return $best;
        }

        if ($countMissingAsZero) {
            return $this->mergedCountingBlanks($chosen, $typeIds, $studentId, $subjectId, $weights, $best);
        }

        if ($best === null) {
            return null;
        }

        // Absent and descriptive (grade-only) results keep the latest
        // behaviour; a weighted mean only makes sense for numeric marks.
        if ($best['grade'] !== '') {
            return $best;
        }

        $sum = 0.0;
        $weightSum = 0.0;
        foreach ($typeIds as $typeId) {
            $weight = (float) ($weights[$typeId] ?? 0);
            if ($weight <= 0) {
                continue;
            }
            $row = $chosen[$typeId][$studentId][$subjectId] ?? null;
            $grade = trim((string) ($row['grade'] ?? ''));
            $absent = $row !== null && strcasecmp($grade, 'AB') === 0;
            if ($row !== null && ($row['mark'] ?? null) === null && ! $absent && $grade !== '') {
                return $best;
            }
            $value = ($row !== null && ($row['mark'] ?? null) !== null && ! $absent) ? (float) $row['mark'] : 0.0;
            $sum += $value * $weight;
            $weightSum += $weight;
        }

        if ($weightSum <= 0) {
            return $best;
        }

        return [
            'mark' => $sum / $weightSum,
            'grade' => '',
            'scheduled' => $best['scheduled'] ?? 0,
            'examId' => $best['examId'] ?? 0,
        ];
    }

    /**
     * A weighted mean that treats a blank or an absence as mark 0.
     * A subject with no numeric mark stays blank or absent, so the cell can
     * print Missing or ABS instead of 0.
     *
     * @param array<int, array<int, array<int, array{mark: float, grade: string, scheduled: int, examId: int}>>> $chosen
     * @param list<int> $typeIds
     * @param array<int, float> $weights
     * @param array{mark: float, grade: string, scheduled: int, examId: int}|null $best
     * @return array{mark: float, grade: string, scheduled: int, examId: int}|null
     */
    private function mergedCountingBlanks(array $chosen, array $typeIds, int $studentId, int $subjectId, array $weights, ?array $best): ?array
    {
        $sum = 0.0;
        $weightSum = 0.0;
        $numeric = false;
        $absent = null;
        foreach ($typeIds as $typeId) {
            $weight = (float) ($weights[$typeId] ?? 0);
            if ($weight <= 0) {
                continue;
            }
            $row = $chosen[$typeId][$studentId][$subjectId] ?? null;
            $weightSum += $weight;
            if ($row !== null && $row['mark'] !== null) {
                $sum += (float) $row['mark'] * $weight;
                $numeric = true;
                continue;
            }
            if ($row !== null && strcasecmp((string) $row['grade'], 'AB') === 0) {
                $absent = $row;
            }
        }

        if (! $numeric || $weightSum <= 0) {
            return $absent ?? $best;
        }

        return [
            'mark' => $sum / $weightSum,
            'grade' => '',
            'scheduled' => $best['scheduled'] ?? 0,
            'examId' => $best['examId'] ?? 0,
        ];
    }

    /**
     * @param array{mark: float, grade: string, scheduled: int, examId: int}|null $choice
     */
    private function cell(ResultsPolicy $policy, int $schoolId, int $standardId, int $subjectId, ?array $choice): ResultCell
    {
        if ($choice === null) {
            return $this->blankCell($policy, $schoolId, $standardId, $subjectId, ResultCell::MISSING);
        }
        if ($policy->isAbsentGrade($choice['grade'])) {
            if ($policy->countMissingAsZero) {
                return $this->blankCell($policy, $schoolId, $standardId, $subjectId, ResultCell::ABSENT);
            }
            $label = $choice['grade'] === '' ? null : $choice['grade'];

            return new ResultCell($subjectId, null, $label, null, ResultCell::ABSENT);
        }

        if ($choice['mark'] === null) {
            return $this->blankCell($policy, $schoolId, $standardId, $subjectId, ResultCell::MISSING);
        }

        $mark = $policy->round((float) $choice['mark']);

        return new ResultCell(
            $subjectId,
            $mark,
            $policy->gradingScale->labelFor($schoolId, $standardId, $mark),
            $policy->gradingScale->pointsFor($schoolId, $standardId, $mark),
            ResultCell::MARKED,
        );
    }

    /**
     * A blank stays mark-less so the card can print Missing or ABS.
     * When the policy counts it, the points are the school's zero band
     * (F9, 9 points on the default primary scale). Otherwise the points stay empty.
     */
    private function blankCell(ResultsPolicy $policy, int $schoolId, int $standardId, int $subjectId, string $status): ResultCell
    {
        if (! $policy->countMissingAsZero) {
            return new ResultCell($subjectId, null, null, null, $status);
        }

        return new ResultCell(
            $subjectId,
            null,
            $policy->gradingScale->labelFor($schoolId, $standardId, 0),
            $policy->gradingScale->pointsFor($schoolId, $standardId, 0),
            $status,
        );
    }

    /**
     * English, Mathematics, Science, and Social Studies. Longer labels
     * some schools already store are the same four subjects.
     */
    private function countsInDivision(string $name): bool
    {
        $normalised = mb_strtolower(trim((string) preg_replace('/\s+/', ' ', $name)));
        $aliases = [
            'english language' => 'english',
            'integrated science' => 'science',
            'sst' => 'social studies',
        ];

        return in_array($aliases[$normalised] ?? $normalised, [
            'english',
            'mathematics',
            'science',
            'social studies',
        ], true);
    }

    /**
     * The mark total still counts every subject. The aggregate passed to
     * the existing division rule is only the four cores. A missing core
     * already carries the school's zero-band points.
     *
     * @param array<int, ResultCell> $cells
     * @param list<int> $divisionSubjectIds
     * @return array{0: ?float, 1: int, 2: ?float, 3: ?int, 4: ?string, 5: ?float, 6: ?float}
     */
    private function totals(ResultsPolicy $policy, array $cells, array $divisionSubjectIds = []): array
    {
        $inDivision = array_fill_keys($divisionSubjectIds, true);
        $total = 0.0;
        $counted = 0;
        $points = 0;
        $pointsSeen = false;
        foreach ($cells as $cell) {
            $countedBlank = $policy->countMissingAsZero
                && ($cell->status === ResultCell::MISSING || $cell->status === ResultCell::ABSENT);
            if (! $countedBlank && ($cell->status !== ResultCell::MARKED || $cell->mark === null)) {
                continue;
            }
            if (! $countedBlank) {
                $total += $cell->mark;
            }
            $counted++;
            if ($cell->points !== null && isset($inDivision[$cell->subjectId])) {
                $points += $cell->points;
                $pointsSeen = true;
            }
        }
        if ($counted === 0) {
            return [null, 0, null, null, null, null, null];
        }

        $average = $total / $counted;
        $aggregate = $pointsSeen ? $points : null;

        return [
            $total,
            $counted,
            $average,
            $aggregate,
            $policy->divisionRule->division($aggregate, $counted),
            $total,
            $policy->round($average),
        ];
    }

    private function rankKey(ResultsPolicy $policy, ?float $total, ?float $average, ?int $aggregate): ?float
    {
        return match ($policy->rankingBasis) {
            ResultsPolicy::BASIS_AGGREGATE => $aggregate === null ? null : (float) $aggregate,
            ResultsPolicy::BASIS_AVERAGE => $average,
            default => $total,
        };
    }

    /**
     * @param list<array{studentId: int, linkId: int, key: ?float}> $drafts
     * @return array{class: array<int, array{position: ?int, outOf: int}>, stream: array<int, array{position: ?int, outOf: int}>}
     */
    private function positions(ResultsPolicy $policy, array $drafts): array
    {
        $ranked = array_values(array_filter($drafts, fn (array $draft) => $draft['key'] !== null));
        usort($ranked, function (array $left, array $right) use ($policy) {
            $compared = $left['key'] <=> $right['key'];
            if ($policy->higherIsBetter) {
                $compared = -$compared;
            }
            if ($compared !== 0) {
                return $compared;
            }

            return $left['studentId'] <=> $right['studentId'];
        });

        $classPositions = $this->assignShared($ranked);
        $classOutOf = count($ranked);
        $byStream = [];
        foreach ($ranked as $entry) {
            $byStream[$entry['linkId']][] = $entry;
        }

        $streamPositions = [];
        $streamOutOf = [];
        foreach ($byStream as $linkId => $group) {
            foreach ($this->assignShared($group) as $studentId => $position) {
                $streamPositions[$studentId] = $position;
            }
            $streamOutOf[$linkId] = count($group);
        }

        $class = [];
        $stream = [];
        foreach ($drafts as $draft) {
            $id = $draft['studentId'];
            $class[$id] = [
                'position' => $classPositions[$id] ?? null,
                'outOf' => $classOutOf,
            ];
            $stream[$id] = [
                'position' => $streamPositions[$id] ?? null,
                'outOf' => $streamOutOf[$draft['linkId']] ?? 0,
            ];
        }

        return ['class' => $class, 'stream' => $stream];
    }

    /**
     * Shared places: 1, 2, 2, 4.
     *
     * @param list<array{studentId: int, key: ?float}> $sorted
     * @return array<int, int>
     */
    private function assignShared(array $sorted): array
    {
        $map = [];
        $position = 0;
        $index = 0;
        $previous = null;
        foreach ($sorted as $entry) {
            $index++;
            if ($previous === null || $entry['key'] !== $previous) {
                $position = $index;
                $previous = $entry['key'];
            }
            $map[$entry['studentId']] = $position;
        }

        return $map;
    }

    /**
     * @param list<array{id: int, name: string, code: string, submission: string}> $subjects
     * @param list<ResultStudent> $students
     */
    private function summary(array $subjects, array $students): ResultSummary
    {
        $expected = count($students);
        $rows = [];
        foreach ($subjects as $subject) {
            $sum = 0.0;
            $marked = 0;
            foreach ($students as $student) {
                $cell = $student->cell($subject['id']);
                if ($cell !== null && $cell->status === ResultCell::MARKED && $cell->mark !== null) {
                    $sum += $cell->mark;
                    $marked++;
                }
            }
            $rows[] = [
                'subjectId' => $subject['id'],
                'name' => $subject['name'],
                'average' => $marked > 0 ? $sum / $marked : null,
                'markedCount' => $marked,
                'expectedCount' => $expected,
            ];
        }

        return new ResultSummary(
            $rows,
            count(array_filter($rows, fn (array $row) => $row['markedCount'] > 0)),
            count($subjects),
        );
    }

    /**
     * @param list<ResultStudent> $students
     * @return list<ResultStudent>
     */
    private function visible(array $students, ResultsQuery $query): array
    {
        return array_values(array_filter($students, function (ResultStudent $student) use ($query) {
            if ($query->standardLinkId !== null && $student->standardLinkId !== $query->standardLinkId) {
                return false;
            }
            if ($query->studentId !== null && $student->studentId !== $query->studentId) {
                return false;
            }

            return true;
        }));
    }
}
