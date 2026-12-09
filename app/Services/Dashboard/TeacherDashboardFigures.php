<?php

namespace App\Services\Dashboard;

use App\Helpers\SiteHelper;
use App\Models\AcademicTerm;
use App\Models\Academics\Exam;
use App\Models\Academics\ExamMarksSubmission;
use App\Models\Academics\ExamType;
use App\Models\Academics\Marks;
use App\Models\Academics\SchoolGradingSystem;
use App\Models\StandardLink;
use App\Models\StudentAcademic;
use App\Models\StudentParentLink;
use App\Models\User;
use App\Services\ExamAuthorization;
use App\Services\Marks\MarkEntrySheet;
use App\Services\Marks\MarksSubmissionService;
use App\Services\Marks\TermSittings;
use App\Services\Results\ResultsPolicy;
use App\Services\Results\SchoolGradingScale;
use App\Support\DisplayName;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * The teacher dashboard figures (Ledger handoff, section 9, boards D2-CT and D3-ST). A teacher who heads
 * a stream this year sees the class teacher view of that stream; any other teacher sees the subject
 * teacher view of their own sheets. Results groups come from SchoolDashboardFigures::statuses, review
 * counts from MarksSubmissionService (the Review marks list), and sheet counts from MarkEntrySheet (the
 * marks sheet itself), so every number equals the page it links to.
 */
final class TeacherDashboardFigures
{
    public function __construct(
        private SchoolDashboardFigures $school,
        private MarksSubmissionService $submissions,
        private MarkEntrySheet $sheet,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function forTeacher(User $teacher, ?CarbonInterface $today = null): array
    {
        $today ??= now();
        $schoolId = (int) $teacher->school_id;
        $year = $schoolId > 0 ? SiteHelper::getAcademicYear($schoolId) : null;
        $term = $year ? $this->school->currentTerm($schoolId, (int) $year->id, $today) : null;
        $headed = $year ? app(ExamAuthorization::class)->sectionIdsForClassTeacher($teacher, $schoolId, (int) $year->id) : [];
        $head = $headed === [] ? null : StandardLink::query()
            ->where('school_id', $schoolId)->where('academic_year_id', $year->id)
            ->whereIn('section_id', $headed)->with(['standard', 'section'])->orderBy('id')->first();

        $base = [
            'term' => $term,
            'yearName' => (string) ($year->name ?? ''),
            'role' => $head ? 'class' : 'subject',
        ];

        $figures = $head
            ? $this->classTeacher($teacher, $schoolId, $head, $headed, $term)
            : $this->subjectTeacher($teacher, $schoolId, $year ? (int) $year->id : 0, $term);
        $base['subLine'] = implode(' · ', array_values(array_filter([
            $today->format('l j F Y'),
            $term ? trim($term->name.' '.($year->name ?? '')) : null,
            $figures['sitting']?->name,
        ])));

        return $base + $figures;
    }

    /**
     * @param  list<int>  $headed
     * @return array<string, mixed>
     */
    private function classTeacher(User $teacher, int $schoolId, StandardLink $link, array $headed, ?AcademicTerm $term): array
    {
        $stream = self::streamName($link);
        $learnerIds = $this->learnerIds($schoolId, [(int) $link->id]);
        $sitting = $term && $link->section ? $this->lastSitting(app(TermSittings::class)->inOrder($schoolId, $term, $link->section)) : null;
        $exams = ($term && $sitting) ? Exam::query()
            ->where('school_id', $schoolId)->where('academic_term_id', $term->id)->where('exam_type_id', $sitting->id)
            ->where('section_id', $link->section_id)->whereNull('deleted_at')->whereNotNull('subject_id')
            ->with('subject:id,name')->get() : collect();
        $statuses = $this->school->statuses($schoolId, $exams);
        $approved = $exams->filter(fn (Exam $e) => ($statuses[$e->id] ?? null) === SchoolDashboardFigures::APPROVED)
            ->sortBy(fn (Exam $e) => self::subjectName($e))->values();
        $notApproved = $exams->reject(fn (Exam $e) => ($statuses[$e->id] ?? null) === SchoolDashboardFigures::APPROVED)
            ->map(fn (Exam $e) => self::subjectName($e))->sort()->values()->all();
        $entering = $exams->filter(fn (Exam $e) => ($statuses[$e->id] ?? null) === SchoolDashboardFigures::ENTERING)
            ->sortBy(fn (Exam $e) => self::subjectName($e))->values();

        $review = $this->submissions->awaitingReview($schoolId, $headed)
            ->reorder()->orderBy('submitted_at')->orderBy('id')
            ->with(['subject:id,name', 'teacher.userprofile'])->get();

        return [
            'sitting' => $sitting,
            'stream' => $stream,
            'learners' => count($learnerIds),
            'subjects' => ['approved' => $approved->count(), 'total' => $exams->count(), 'notApproved' => $notApproved],
            'toReview' => $review->map(fn (ExamMarksSubmission $s) => [
                'subject' => DisplayName::proper((string) ($s->subject?->name ?? 'A subject')),
                'teacher' => self::personName($s->teacher),
                'since' => $s->submitted_at,
                'exam_id' => (int) $s->exam_id,
            ])->values()->all(),
            'entering' => $entering->map(fn (Exam $e) => [
                'subject' => self::subjectName($e),
                'teacher' => self::personName(User::query()->with('userprofile')->find($e->teacher_id)),
            ])->all(),
            'parentsWithoutPhone' => $this->parentsWithoutPhone($schoolId, $learnerIds),
            'gradeSpread' => $approved->isEmpty() ? null : $this->gradeSpread($schoolId, $link, $approved->first(), $learnerIds),
            'lowest' => $this->lowest($schoolId, $approved, $learnerIds),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function subjectTeacher(User $teacher, int $schoolId, int $yearId, ?AcademicTerm $term): array
    {
        $exams = $term ? Exam::query()
            ->where('school_id', $schoolId)->where('academic_term_id', $term->id)->where('teacher_id', $teacher->id)
            ->whereNull('deleted_at')->whereNotNull('subject_id')
            ->with(['subject:id,name', 'section', 'examType'])->orderBy('id')->get() : collect();
        // The class teacher who approves a sheet is the stream's class teacher this year.
        $approvers = ($yearId > 0 && $exams->isNotEmpty()) ? StandardLink::query()
            ->where('school_id', $schoolId)->where('academic_year_id', $yearId)
            ->whereIn('section_id', $exams->pluck('section_id')->unique()->all())->whereNotNull('class_teacher_id')
            ->with('teacher.userprofile')->get()->keyBy(fn (StandardLink $l) => (int) $l->section_id) : collect();
        $sitting = $term ? $this->lastSitting(app(TermSittings::class)->inOrder($schoolId, $term, null)) : null;
        $submissions = $exams->isEmpty() ? collect() : ExamMarksSubmission::query()
            ->where('school_id', $schoolId)->whereIn('exam_id', $exams->pluck('id')->all())->get()->keyBy('exam_id');

        $sheets = [];
        $waiting = [];
        $returned = [];
        foreach ($exams as $exam) {
            $submission = $submissions->get($exam->id);
            if ($submission && $submission->approval_status === 'approved') {
                continue;
            }
            $label = ['subject' => self::subjectName($exam), 'stream' => (string) ($exam->section?->name ?? 'Class'), 'sitting' => (string) ($exam->examType?->name ?? ''), 'exam_id' => (int) $exam->id];
            if ($submission && in_array($submission->status, ['submitted', 'locked'], true) && in_array($submission->approval_status, ['pending', null], true)) {
                $waiting[] = $label + ['classTeacher' => self::personName($approvers->get((int) $exam->section_id)?->teacher), 'since' => $submission->submitted_at];

                continue;
            }
            $built = $this->sheet->build($exam, $teacher, null);
            $above = array_values(array_filter($built['rows'], fn ($r) => $r['state'] === \App\Services\Marks\MarkSheetCount::ABOVE_100));
            $row = $label + ['count' => $built['count'], 'above' => $above === [] ? null : ['name' => $above[0]['name'], 'value' => $above[0]['value'], 'count' => count($above)]];
            if ($submission && $submission->isReturned()) {
                $returned[] = $row + ['reason' => trim((string) ($submission->rejection_reason ?: $submission->reopen_reason))];
            }
            $sheets[] = $row;
        }

        $inSitting = $sitting ? $exams->where('exam_type_id', $sitting->id) : collect();
        $approved = $inSitting->filter(fn (Exam $e) => $submissions->get($e->id)?->approval_status === 'approved')->count();
        // The streams this teacher teaches this year: a subject allocation, or an exam they mark this term.
        $linkIds = $yearId > 0 ? StandardLink::query()->where('school_id', $schoolId)->where('academic_year_id', $yearId)
            ->where(fn ($q) => $q->whereIn('id', $teacher->currentYearStandardLinkIds())
                ->orWhereIn('section_id', $exams->pluck('section_id')->unique()->all()))
            ->pluck('id')->map(fn ($id) => (int) $id)->all() : [];

        return [
            'sitting' => $sitting,
            'sheets' => $sheets,
            'waiting' => $waiting,
            'returned' => $returned,
            'approved' => $approved,
            'ownSubjects' => $inSitting->count(),
            'learners' => count($this->learnerIds($schoolId, $linkIds)),
            'streams' => count($linkIds),
        ];
    }

    /** @param list<ExamType> $sittings */
    private function lastSitting(array $sittings): ?ExamType
    {
        return $sittings === [] ? null : end($sittings);
    }

    /**
     * @param  list<int>  $linkIds
     * @return list<int>
     */
    private function learnerIds(int $schoolId, array $linkIds): array
    {
        if ($linkIds === []) {
            return [];
        }

        return StudentAcademic::query()
            ->where('student_academics.school_id', $schoolId)
            ->whereIn('standardLink_id', $linkIds)
            ->join('users', 'users.id', '=', 'student_academics.user_id')
            ->where('users.status', 'active')
            ->where('users.usergroup_id', 6)
            ->distinct()
            ->pluck('student_academics.user_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Learners whose every active parent has no phone number.
     *
     * @param  list<int>  $learnerIds
     * @return list<array{learner: string, learner_id: int}>
     */
    private function parentsWithoutPhone(int $schoolId, array $learnerIds): array
    {
        if ($learnerIds === []) {
            return [];
        }
        $links = StudentParentLink::query()->where('school_id', $schoolId)->whereIn('student_id', $learnerIds)
            ->with(['userParent:id,mobile_no,status'])->get()->groupBy('student_id');
        $out = [];
        foreach ($links as $studentId => $rows) {
            $parents = $rows->map->userParent->filter(fn ($p) => $p && $p->status === 'active');
            if ($parents->isNotEmpty() && $parents->every(fn ($p) => trim((string) $p->mobile_no) === '')) {
                $out[] = ['learner' => self::personName(User::query()->with('userprofile')->find($studentId)), 'learner_id' => (int) $studentId];
            }
        }
        usort($out, fn ($a, $b) => $a['learner'] <=> $b['learner']);

        return $out;
    }

    /**
     * One bar per grade of the school's scale, for one approved subject. A dash or no mark counts as 0.
     *
     * @param  list<int>  $learnerIds
     * @return array{subject: string, learners: int, bars: list<array{grade: string, count: int}>}
     */
    private function gradeSpread(int $schoolId, StandardLink $link, Exam $exam, array $learnerIds): array
    {
        $scale = app(SchoolGradingScale::class);
        $standardId = (int) $link->standard_id;
        $grades = SchoolGradingSystem::query()->where('school_id', $schoolId)->where('standard_id', $standardId)
            ->orderByDesc('min_score')->pluck('grade')->map(fn ($g) => trim((string) $g))->filter()->unique()->values()->all();
        $counts = array_fill_keys($grades, 0);
        $marks = Marks::query()->where('school_id', $schoolId)->where('exam_id', $exam->id)
            ->whereIn('student_id', $learnerIds)->get(['student_id', 'marks'])->keyBy('student_id');
        foreach ($learnerIds as $id) {
            $value = $marks->get($id)?->marks;
            $mark = is_numeric($value) ? ResultsPolicy::roundTo((float) $value) : 0.0;
            $grade = $scale->labelFor($schoolId, $standardId, $mark);
            if ($grade !== null && array_key_exists($grade, $counts)) {
                $counts[$grade]++;
            }
        }

        return [
            'subject' => self::subjectName($exam),
            'learners' => count($learnerIds),
            'bars' => array_map(fn ($g) => ['grade' => $g, 'count' => $counts[$g]], array_keys($counts)),
        ];
    }

    /**
     * The three learners with the lowest average over the approved subjects. A dash or no mark is 0.
     *
     * @param  Collection<int, Exam>  $approved
     * @param  list<int>  $learnerIds
     * @return list<array{name: string, average: int, learner_id: int}>
     */
    private function lowest(int $schoolId, Collection $approved, array $learnerIds): array
    {
        if ($approved->isEmpty() || $learnerIds === []) {
            return [];
        }
        $totals = array_fill_keys($learnerIds, 0.0);
        $marks = Marks::query()->where('school_id', $schoolId)->whereIn('exam_id', $approved->pluck('id')->all())
            ->whereIn('student_id', $learnerIds)->get(['student_id', 'marks']);
        foreach ($marks as $mark) {
            $totals[(int) $mark->student_id] += is_numeric($mark->marks) ? (float) $mark->marks : 0;
        }
        $rows = [];
        foreach ($totals as $id => $total) {
            $rows[] = ['learner_id' => (int) $id, 'average' => (int) ResultsPolicy::roundTo($total / $approved->count())];
        }
        usort($rows, fn ($a, $b) => [$a['average'], $a['learner_id']] <=> [$b['average'], $b['learner_id']]);
        $rows = array_slice($rows, 0, 3);
        $people = User::query()->with('userprofile')->whereIn('id', array_column($rows, 'learner_id'))->get()->keyBy('id');

        return array_map(fn ($r) => $r + ['name' => self::personName($people->get($r['learner_id']))], $rows);
    }

    public static function streamName(StandardLink $link): string
    {
        $name = trim((string) ($link->StandardSection ?? ''));

        return $name !== '' ? $name : trim((string) ($link->section?->name ?? 'Class'));
    }

    private static function subjectName(Exam $exam): string
    {
        return DisplayName::proper((string) ($exam->subject?->name ?? 'A subject'));
    }

    private static function personName(?User $user): string
    {
        if ($user === null) {
            return 'A teacher';
        }
        $name = trim(($user->userprofile->firstname ?? '').' '.($user->userprofile->lastname ?? ''));

        return DisplayName::proper($name !== '' ? $name : (string) $user->name);
    }
}
