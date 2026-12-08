<?php

namespace App\Services\Academics;

use App\Models\Academics\Exam;
use App\Models\Academics\ExamMarksSubmission;
use App\Models\Academics\ExamSet;
use App\Models\Academics\ExamType;
use App\Models\Academics\Marks;
use App\Models\AcademicTerm;
use App\Models\MarksRelease;
use App\Models\School;
use App\Models\StandardLink;
use App\Models\User;
use App\Services\Marks\SittingReleaseLock;
use App\Services\Results\ExamTypeContribution;
use App\Services\Results\ReportComposition;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Exam sets as the admin sees them (boards X1 and X2): one set is one exam type in one term, for
 * the classes that have exams of that type. Every count on the list and the set page comes from
 * unitState(), one subject result (one exam row: one class, one subject) at a time.
 */
class ExamSetOverview
{
    public const APPROVED = 'approved';
    public const WAITING = 'waiting';
    public const ENTERING = 'entering';
    public const NOT_STARTED = 'not_started';

    public const STATUS_NOT_STARTED = 'Not started';
    public const STATUS_OPEN = 'Open';
    public const STATUS_RELEASED = 'Released';

    public function __construct(
        private SittingReleaseLock $releases,
        private ExamTypeContribution $contribution,
        private ReportComposition $composition,
    ) {
    }

    /**
     * The sets of a term, earliest first (by start date, then the order the types were made).
     *
     * @param  list<int>|null  $sectionIds  only these classes (a class teacher); null for every class
     * @return list<array<string, mixed>>
     */
    public function forTerm(School $school, AcademicTerm $term, ?array $sectionIds = null): array
    {
        $exams = $this->exams($school, $term, null, $sectionIds);
        $types = ExamType::query()->whereIn('id', $exams->pluck('exam_type_id')->unique())->get()->keyBy('id');
        $records = $this->records($school, $term);

        $sets = [];
        foreach ($exams->groupBy('exam_type_id') as $typeId => $rows) {
            $type = $types->get((int) $typeId);
            if ($type === null) {
                continue;
            }
            $sets[] = $this->summarise($school, $term, $type, $records->get((int) $typeId), $rows);
        }

        usort($sets, fn (array $a, array $b) => [$a['starts_on'] === null, $a['starts_on']?->getTimestamp() ?? 0, $a['type']->id]
            <=> [$b['starts_on'] === null, $b['starts_on']?->getTimestamp() ?? 0, $b['type']->id]);

        return $sets;
    }

    /**
     * One set with a row per class, or null when the term has no exams of that type.
     *
     * @param  list<int>|null  $sectionIds
     * @return array<string, mixed>|null
     */
    public function detail(School $school, AcademicTerm $term, ExamType $type, ?array $sectionIds = null): ?array
    {
        $exams = $this->exams($school, $term, (int) $type->id, $sectionIds);
        if ($exams->isEmpty()) {
            return null;
        }

        $set = $this->summarise($school, $term, $type, $this->records($school, $term)->get((int) $type->id), $exams);
        $set['on_report'] = $this->contribution->contributes($type, $this->preferences($school));

        return $set;
    }

    /** The name a school gives an exam type, else the type's own name. */
    public function name(School $school, ExamType $type): string
    {
        $labels = $this->composition->displayNames((int) $school->id);

        return (string) ($labels[(int) $type->id] ?? $type->name);
    }

    /**
     * The sitting's record, made on first use. It holds the dates; the exams are found by term and type.
     */
    public function record(School $school, AcademicTerm $term, ExamType $type, ?User $actor = null): ExamSet
    {
        return ExamSet::query()->firstOrCreate(
            [
                'school_id' => $school->id,
                'academic_term_id' => $term->id,
                'exam_type_id' => $type->id,
            ],
            [
                'academic_year_id' => $term->academic_year_id,
                'created_by' => $actor?->id,
            ],
        );
    }

    /**
     * Why these dates cannot be saved, or null when they can. Two sets may overlap only when they
     * share no class (owner decision D18, 7 December 2026).
     */
    public function dateConflict(School $school, AcademicTerm $term, ExamType $type, CarbonInterface $start, CarbonInterface $end): ?string
    {
        if ($end->lt($start)) {
            return 'The end date is before the start date.';
        }

        $mine = $this->sectionIdsOf($school, (int) $term->id, (int) $type->id);
        $others = ExamSet::query()
            ->with(['examType', 'term'])
            ->where('school_id', $school->id)
            ->whereNotNull('exam_type_id')
            ->whereNotNull('starts_on')
            ->whereNotNull('ends_on')
            ->where(fn ($query) => $query->where('academic_term_id', '!=', $term->id)->orWhere('exam_type_id', '!=', $type->id))
            ->whereDate('starts_on', '<=', $end->toDateString())
            ->whereDate('ends_on', '>=', $start->toDateString())
            ->orderBy('starts_on')
            ->get();

        foreach ($others as $other) {
            $shared = array_intersect($mine, $this->sectionIdsOf($school, (int) $other->academic_term_id, (int) $other->exam_type_id));
            if ($shared === [] || $other->examType === null) {
                continue;
            }

            $count = count($shared);
            $otherName = $this->name($school, $other->examType);
            $advice = $start->lt($other->starts_on)
                ? 'Choose an end date before '.$other->starts_on->format('j F').'.'
                : 'Choose a start date after '.$other->ends_on->format('j F').'.';

            return $this->name($school, $type).' would overlap '.$otherName.', '.$this->dateRange($other->starts_on, $other->ends_on)
                .', and they share '.$count.' '.($count === 1 ? 'class' : 'classes').'. '.$advice;
        }

        return null;
    }

    /**
     * How many results stop the set being removed. A set can be removed only before any mark is
     * entered in it (owner decision D19): a mark, an ABS, a submission or a release all count.
     *
     * @return array{marks: int, approved: int, released: bool}
     */
    public function removalBlockers(School $school, AcademicTerm $term, ExamType $type): array
    {
        $exams = $this->exams($school, $term, (int) $type->id, null);
        $ids = $exams->pluck('id')->map(fn ($id) => (int) $id)->all();
        if ($ids === []) {
            return ['marks' => 0, 'approved' => 0, 'released' => false];
        }

        $withMarks = $this->examIdsWithMarks($school, $ids);
        $submissions = ExamMarksSubmission::query()->where('school_id', $school->id)->whereIn('exam_id', $ids)->get(['exam_id', 'approval_status']);
        $touched = array_unique([...$withMarks, ...$submissions->pluck('exam_id')->map(fn ($id) => (int) $id)->all()]);
        $released = MarksRelease::query()
            ->where('school_id', $school->id)
            ->whereIn('status', [
                MarksRelease::STATUS_SCHEDULED, MarksRelease::STATUS_SENDING, MarksRelease::STATUS_RELEASED,
                MarksRelease::STATUS_FAILED, MarksRelease::STATUS_REOPENED,
            ])
            ->whereHas('exam', fn ($sitting) => $sitting
                ->where('school_id', $school->id)
                ->where('academic_term_id', $term->id)
                ->where('exam_type_id', $type->id))
            ->exists();

        return [
            'marks' => count($touched),
            'approved' => $submissions->where('approval_status', 'approved')->count(),
            'released' => $released,
        ];
    }

    public function dateRange(?CarbonInterface $start, ?CarbonInterface $end): string
    {
        if ($start === null || $end === null) {
            return 'Not set';
        }
        if ($start->isSameDay($end)) {
            return $start->format('j F Y');
        }
        if ($start->year !== $end->year) {
            return $start->format('j F Y').' to '.$end->format('j F Y');
        }
        if ($start->month !== $end->month) {
            return $start->format('j F').' to '.$end->format('j F Y');
        }

        return $start->format('j').' to '.$end->format('j F Y');
    }

    /**
     * One subject result's state, the single counting rule for this page.
     */
    public function unitState(?ExamMarksSubmission $submission, bool $hasMarks): string
    {
        if ($submission !== null && $submission->approval_status === 'approved') {
            return self::APPROVED;
        }
        if ($submission !== null && $submission->status === 'submitted') {
            return self::WAITING;
        }
        if ($hasMarks || $submission !== null) {
            return self::ENTERING;
        }

        return self::NOT_STARTED;
    }

    /**
     * @param  Collection<int, Exam>  $exams  the set's exams, already scoped
     * @return array<string, mixed>
     */
    private function summarise(School $school, AcademicTerm $term, ExamType $type, ?ExamSet $record, Collection $exams): array
    {
        $ids = $exams->pluck('id')->map(fn ($id) => (int) $id)->all();
        $withMarks = array_fill_keys($this->examIdsWithMarks($school, $ids), true);
        $submissions = ExamMarksSubmission::query()
            ->where('school_id', $school->id)
            ->whereIn('exam_id', $ids)
            ->orderBy('id')
            ->get()
            ->keyBy(fn (ExamMarksSubmission $row) => (int) $row->exam_id);
        $teachers = $this->classTeachers($school, $term, $exams->pluck('section_id')->unique()->all());

        $counts = [self::APPROVED => 0, self::WAITING => 0, self::ENTERING => 0, self::NOT_STARTED => 0];
        $classes = [];
        $releasedOn = null;
        foreach ($exams->groupBy('section_id') as $sectionId => $rows) {
            $classCounts = [self::APPROVED => 0, self::WAITING => 0, self::ENTERING => 0, self::NOT_STARTED => 0];
            foreach ($rows as $exam) {
                $state = $this->unitState($submissions->get((int) $exam->id), isset($withMarks[(int) $exam->id]));
                $counts[$state]++;
                $classCounts[$state]++;
            }
            $release = $this->releases->released($rows->first(), (int) $sectionId);
            if ($release !== null) {
                $at = $release->released_at ?? $release->scheduled_at;
                $releasedOn = $at !== null && ($releasedOn === null || $at->gt($releasedOn)) ? $at : $releasedOn;
            }
            $total = $rows->count();
            $classes[] = [
                'id' => (int) $sectionId,
                'name' => (string) ($rows->first()->section->name ?? 'Class'),
                'teacher' => $teachers[(int) $sectionId] ?? '',
                'approved' => $classCounts[self::APPROVED],
                'total' => $total,
                'status' => $this->classStatus($release !== null, $classCounts, $total),
            ];
        }
        usort($classes, fn (array $a, array $b) => strnatcasecmp($a['name'], $b['name']));
        // Releases are stored in UTC; the page speaks the school's time.
        $releasedOn = $releasedOn?->copy()->setTimezone((string) config('app.timezone'));

        $total = $exams->count();
        $allReleased = $classes !== [] && collect($classes)->every(fn (array $class) => $class['status'] === 'Released');
        $started = $counts[self::NOT_STARTED] < $total;
        $startsOn = $record?->starts_on;
        $status = match (true) {
            $allReleased => self::STATUS_RELEASED,
            ! $started && ($startsOn === null || $startsOn->isFuture()) => self::STATUS_NOT_STARTED,
            default => self::STATUS_OPEN,
        };

        return [
            'type' => $type,
            'term' => $term,
            'name' => $this->name($school, $type),
            'record' => $record,
            'starts_on' => $startsOn,
            'ends_on' => $record?->ends_on,
            'dates' => $this->dateRange($startsOn, $record?->ends_on),
            'status' => $status,
            'released_on' => $allReleased ? $releasedOn : null,
            'counts' => $counts,
            'total' => $total,
            'started' => $started,
            'classes' => $classes,
            'results' => $this->resultsLine($counts, $total, $started, $allReleased ? $releasedOn : null),
            'opening' => $this->openingLine($status, $startsOn, $allReleased ? $releasedOn : null),
        ];
    }

    /** @param array<string, int> $counts */
    private function classStatus(bool $released, array $counts, int $total): string
    {
        return match (true) {
            $released => 'Released',
            $counts[self::APPROVED] === $total => 'All approved',
            $counts[self::NOT_STARTED] === $total => 'No results yet',
            $counts[self::WAITING] > 0 && $counts[self::ENTERING] === 0 && $counts[self::NOT_STARTED] === 0 => 'Waiting for approval',
            default => 'In progress',
        };
    }

    /** @param array<string, int> $counts */
    private function resultsLine(array $counts, int $total, bool $started, ?CarbonInterface $releasedOn): string
    {
        if (! $started) {
            return 'No marks yet';
        }
        $line = $counts[self::APPROVED].' of '.$total.' approved';

        return $releasedOn !== null ? $line.', released '.$releasedOn->format('j F') : $line;
    }

    private function openingLine(string $status, ?CarbonInterface $startsOn, ?CarbonInterface $releasedOn): string
    {
        return match (true) {
            $status === self::STATUS_RELEASED && $releasedOn !== null => 'Released on '.$releasedOn->format('j F').'.',
            $status === self::STATUS_NOT_STARTED && $startsOn !== null => 'Starts on '.$startsOn->format('j F').'. Teachers can enter marks once it starts.',
            $status === self::STATUS_NOT_STARTED => 'Dates not set yet. Teachers can already enter marks.',
            $startsOn !== null && ! $startsOn->isFuture() => 'Started on '.$startsOn->format('j F').'. Teachers can enter marks.',
            default => 'Teachers can enter marks.',
        };
    }

    /**
     * @param  list<int>|null  $sectionIds
     * @return Collection<int, Exam>
     */
    private function exams(School $school, AcademicTerm $term, ?int $typeId, ?array $sectionIds): Collection
    {
        return Exam::query()
            ->with('section')
            ->where('school_id', $school->id)
            ->where('academic_term_id', $term->id)
            ->when($typeId !== null, fn ($query) => $query->where('exam_type_id', $typeId))
            ->when($sectionIds !== null, fn ($query) => $query->whereIn('section_id', $sectionIds))
            ->orderBy('id')
            ->get(['id', 'school_id', 'section_id', 'subject_id', 'exam_type_id', 'academic_term_id']);
    }

    /** @return Collection<int, ExamSet> keyed by exam type id */
    private function records(School $school, AcademicTerm $term): Collection
    {
        return ExamSet::query()
            ->where('school_id', $school->id)
            ->where('academic_term_id', $term->id)
            ->whereNotNull('exam_type_id')
            ->orderBy('id')
            ->get()
            ->keyBy(fn (ExamSet $set) => (int) $set->exam_type_id);
    }

    /** @return list<int> */
    private function sectionIdsOf(School $school, int $termId, int $typeId): array
    {
        return Exam::query()
            ->where('school_id', $school->id)
            ->where('academic_term_id', $termId)
            ->where('exam_type_id', $typeId)
            ->distinct()
            ->pluck('section_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @param  list<int>  $examIds
     * @return list<int>
     */
    private function examIdsWithMarks(School $school, array $examIds): array
    {
        if ($examIds === []) {
            return [];
        }

        return Marks::query()
            ->where('school_id', $school->id)
            ->whereIn('exam_id', $examIds)
            ->where(fn ($query) => $query->whereNotNull('marks')->orWhere('absent', 1))
            ->distinct()
            ->pluck('exam_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * The class teacher of each class this year: the first stream that has one.
     *
     * @param  list<int>  $sectionIds
     * @return array<int, string>
     */
    private function classTeachers(School $school, AcademicTerm $term, array $sectionIds): array
    {
        $links = StandardLink::query()
            ->with('teacher')
            ->where('school_id', $school->id)
            ->where('academic_year_id', $term->academic_year_id)
            ->whereIn('section_id', $sectionIds)
            ->whereNotNull('class_teacher_id')
            ->orderBy('id')
            ->get(['id', 'section_id', 'class_teacher_id']);

        $names = [];
        foreach ($links as $link) {
            $sectionId = (int) $link->section_id;
            if (! isset($names[$sectionId]) && $link->teacher !== null) {
                $names[$sectionId] = (string) $link->teacher->name;
            }
        }

        return $names;
    }

    /** @return array<int|string, mixed>|null */
    private function preferences(School $school): ?array
    {
        $prefs = $school->exam_type_preferences;

        return is_array($prefs) ? $prefs : null;
    }
}
