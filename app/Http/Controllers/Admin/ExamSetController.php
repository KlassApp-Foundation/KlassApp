<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Academics\Exam;
use App\Models\Academics\ExamSet;
use App\Models\Academics\ExamType;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\School;
use App\Models\Section;
use App\Models\Standard;
use App\Models\StandardLink;
use App\Models\User;
use App\Services\Academics\ExamSetOverview;
use App\Services\Academics\ExamSetService;
use App\Services\ExamAuthorization;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * One page that creates a term's exam set: term, exam types, and the classes
 * (or the whole school). Classes are chips grouped by level (standards.order);
 * a class's streams sit behind a <details> so the page stays short until the
 * admin asks for them. Admins see every class; a class teacher sees only the
 * classes they head, and only those are accepted on submit.
 */
class ExamSetController extends Controller
{
    public function __construct(
        private ExamSetService $sets,
        private ExamAuthorization $authorization,
        private ExamSetOverview $overview,
    ) {
    }

    public function create(Request $request)
    {
        [$user, $school, $year, $isTeacher] = $this->context();
        $classes = $this->classes($user, $school, $year, $isTeacher);

        return view('admin.exams.exam-set-create', [
            'school' => $school,
            'year' => $year,
            'terms' => AcademicTerm::query()
                ->where('school_id', $school->id)
                ->when($year, fn ($q) => $q->where('academic_year_id', $year->id))
                ->orderBy('starts_on')
                ->get(),
            'types' => ExamType::visibleToSchool($school->id)->orderBy('id')->get(),
            'defaultTypeIds' => $this->defaultTypeIds($school),
            'classGroups' => $this->classGroups($school, $year, $classes),
            'isTeacher' => $isTeacher,
            'layout' => $isTeacher ? 'layouts.teacher.layout' : 'layouts.admin.layout',
            'action' => $isTeacher ? route('teacher.exam-sets.store') : route('admin.exam-sets.store'),
            'selectedTermId' => (int) $request->get('term', $this->currentTermId($school)),
        ]);
    }

    public function store(Request $request)
    {
        [$user, $school, $year, $isTeacher] = $this->context();

        $data = $request->validate([
            'academic_term_id' => ['required', 'integer'],
            'type_ids' => ['required', 'array', 'min:1'],
            'type_ids.*' => ['integer'],
            'whole_school' => ['nullable', 'boolean'],
            'standard_ids' => ['nullable', 'array'],
            'standard_ids.*' => ['integer'],
            'stream_ids' => ['nullable', 'array'],
            'stream_ids.*' => ['integer'],
        ]);

        $term = AcademicTerm::query()
            ->where('school_id', $school->id)
            ->findOrFail((int) $data['academic_term_id']);

        // Only types this school can see: shared rows or its own.
        $typeIds = ExamType::visibleToSchool($school->id)
            ->whereIn('id', array_map('intval', $data['type_ids']))
            ->pluck('id')
            ->all();

        if ($typeIds === []) {
            return back()->withInput()->withErrors(['type_ids' => 'Choose at least one exam type.']);
        }

        $classes = $this->classes($user, $school, $year, $isTeacher);
        $allowed = $classes->pluck('id')->map(fn ($id) => (int) $id)->all();
        $wholeSchool = ! $isTeacher && (bool) ($data['whole_school'] ?? false);
        $classIds = $wholeSchool
            ? $this->sets->baseSectionIds($school)
            : array_values(array_intersect(array_map('intval', $data['standard_ids'] ?? []), $allowed));

        if (! $wholeSchool && $classIds === []) {
            return back()->withInput()->withErrors(['standard_ids' => 'Choose at least one class, or the whole school.']);
        }

        // A stream gets its own exam only when the admin expanded the class
        // and picked it explicitly; a class teacher may only pick streams of
        // the classes they head.
        $streamIds = array_values(array_intersect(
            array_map('intval', $data['stream_ids'] ?? []),
            $this->streamsFor($school, $classes)->pluck('id')->map(fn ($id) => (int) $id)->all(),
        ));

        $result = $this->sets->create($school, $term, $typeIds, array_values(array_unique([...$classIds, ...$streamIds])), $user);

        $message = $result['created'].' exam'.($result['created'] === 1 ? '' : 's').' created';
        if ($result['skipped'] > 0) {
            $message .= ', '.$result['skipped'].' already existed';
        }
        $message .= ' for '.$term->name.'.';

        return redirect()
            ->route($this->routeNames($isTeacher)['show'], ['term' => $term->id, 'type' => $typeIds[0]])
            ->with('successmessage', $message);
    }

    /** Exam sets list (board X1): the sets of one term, chosen with ?term=. */
    public function index(Request $request)
    {
        [$user, $school, $year, $isTeacher] = $this->context();
        $terms = $this->termOptions($school);
        $chosen = (int) $request->query('term', $this->currentTermId($school));
        $term = $terms->firstWhere('id', $chosen) ?? $terms->firstWhere('id', $this->currentTermId($school)) ?? $terms->first();
        $sets = $term ? $this->overview->forTerm($school, $term, $this->teacherSectionIds($user, $school, $year, $isTeacher)) : [];

        return view('admin.exams.exam-sets-index', [
            'school' => $school,
            'term' => $term,
            'terms' => $terms,
            'sets' => $sets,
            'summary' => $this->listSummary($sets),
            'footer' => $this->listFooter($sets, $term),
            'isTeacher' => $isTeacher,
            'layout' => $isTeacher ? 'layouts.teacher.layout' : 'layouts.admin.layout',
            'routes' => $this->routeNames($isTeacher),
        ]);
    }

    /** One exam set (board X2): one exam type in one term, a row per class. */
    public function show(int $term, int $type)
    {
        [$user, $school, $year, $isTeacher] = $this->context();
        [$termRow, $typeRow] = $this->sitting($school, $term, $type);
        $set = $this->overview->detail($school, $termRow, $typeRow, $this->teacherSectionIds($user, $school, $year, $isTeacher));
        abort_if($set === null, 404);

        return view('admin.exams.exam-set-show', [
            'school' => $school,
            'set' => $set,
            'canManage' => ! $isTeacher,
            'blockers' => $isTeacher ? null : $this->overview->removalBlockers($school, $termRow, $typeRow),
            'termLabel' => $this->termLabel($termRow),
            'termSetCount' => $isTeacher ? 0 : count($this->overview->forTerm($school, $termRow)),
            'isTeacher' => $isTeacher,
            'layout' => $isTeacher ? 'layouts.teacher.layout' : 'layouts.admin.layout',
            'routes' => $this->routeNames($isTeacher),
        ]);
    }

    /** Links made before sets had their own page pointed at the old run id: send them on. */
    public function legacyShow(int $batch)
    {
        [, $school, , $isTeacher] = $this->context();
        $set = ExamSet::query()->where('school_id', $school->id)->whereKey($batch)->firstOrFail();
        $typeId = (int) ($set->exam_type_id ?: Exam::query()
            ->where('school_id', $school->id)
            ->where('exam_set_id', $set->id)
            ->orderBy('exam_type_id')
            ->value('exam_type_id'));
        abort_if($typeId === 0, 404);

        return redirect()->route($this->routeNames($isTeacher)['show'], ['term' => $set->academic_term_id, 'type' => $typeId]);
    }

    public function updateDates(Request $request, int $term, int $type)
    {
        [$user, $school, , $isTeacher] = $this->context();
        abort_if($isTeacher, 403);
        [$termRow, $typeRow] = $this->sitting($school, $term, $type);

        $data = $request->validate([
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date'],
        ], [
            'starts_on.required' => 'Choose a start date.',
            'ends_on.required' => 'Choose an end date.',
        ]);
        $start = \Illuminate\Support\Carbon::parse($data['starts_on'])->startOfDay();
        $end = \Illuminate\Support\Carbon::parse($data['ends_on'])->startOfDay();

        $conflict = $this->overview->dateConflict($school, $termRow, $typeRow, $start, $end);
        if ($conflict !== null) {
            return back()->withInput()->withErrors(['ends_on' => $conflict], 'dates');
        }

        $record = $this->overview->record($school, $termRow, $typeRow, $user);
        $record->forceFill(['starts_on' => $start->toDateString(), 'ends_on' => $end->toDateString()])->save();

        return redirect()
            ->route('admin.exam-sets.show', ['term' => $termRow->id, 'type' => $typeRow->id])
            ->with('successmessage', $this->overview->name($school, $typeRow).' runs '.$this->overview->dateRange($start, $end).'.');
    }

    public function destroy(int $term, int $type)
    {
        [, $school, , $isTeacher] = $this->context();
        abort_if($isTeacher, 403);
        [$termRow, $typeRow] = $this->sitting($school, $term, $type);
        $name = $this->overview->name($school, $typeRow);

        $removed = $this->sets->remove($school, $termRow, $typeRow);
        if ($removed === null) {
            return redirect()
                ->route('admin.exam-sets.show', ['term' => $termRow->id, 'type' => $typeRow->id])
                ->with('failmessage', $name.' can\'t be removed: it already has marks. An exam set can be removed only before any mark is entered.');
        }

        $left = count($this->overview->forTerm($school, $termRow));

        return redirect()
            ->route('admin.exam-sets.index', ['term' => $termRow->id])
            ->with('successmessage', $name.' removed. '.$this->termLabel($termRow).' has '.$left.' exam '.($left === 1 ? 'set' : 'sets').'.');
    }

    /** @return array{0: AcademicTerm, 1: ExamType} */
    private function sitting(School $school, int $term, int $type): array
    {
        $termRow = AcademicTerm::query()->where('school_id', $school->id)->whereKey($term)->firstOrFail();
        $typeRow = ExamType::visibleToSchool($school->id)->whereKey($type)->firstOrFail();

        return [$termRow, $typeRow];
    }

    /** @return list<int>|null */
    private function teacherSectionIds(User $user, School $school, ?AcademicYear $year, bool $isTeacher): ?array
    {
        if (! $isTeacher) {
            return null;
        }

        return $year ? $this->authorization->sectionIdsForClassTeacher($user, (int) $school->id, (int) $year->id) : [];
    }

    /** @return Collection<int, AcademicTerm> every term of the school, newest year first */
    private function termOptions(School $school): Collection
    {
        return AcademicTerm::query()
            ->with('academicYear')
            ->where('school_id', $school->id)
            ->get()
            ->sortBy([
                fn ($a, $b) => (string) ($b->academicYear->name ?? '') <=> (string) ($a->academicYear->name ?? ''),
                fn ($a, $b) => [$a->starts_on === null, (string) $a->starts_on, $a->id] <=> [$b->starts_on === null, (string) $b->starts_on, $b->id],
            ])
            ->values();
    }

    private function termLabel(AcademicTerm $term): string
    {
        return trim($term->name.' '.($term->academicYear->name ?? ''));
    }

    /** @param list<array<string, mixed>> $sets */
    private function listSummary(array $sets): string
    {
        if ($sets === []) {
            return 'No exam sets yet';
        }
        $parts = [count($sets).' exam '.(count($sets) === 1 ? 'set' : 'sets')];
        foreach ([ExamSetOverview::STATUS_OPEN => 'open', ExamSetOverview::STATUS_RELEASED => 'released', ExamSetOverview::STATUS_NOT_STARTED => 'not started'] as $status => $word) {
            $n = count(array_filter($sets, fn (array $set) => $set['status'] === $status));
            if ($n > 0) {
                $parts[] = $n.' '.$word;
            }
        }

        return implode(' · ', $parts);
    }

    /** @param list<array<string, mixed>> $sets */
    private function listFooter(array $sets, ?AcademicTerm $term): string
    {
        if ($term === null) {
            return 'Add a term in Settings first.';
        }
        if ($sets === []) {
            return 'Add the first exam set for '.$this->termLabel($term).'.';
        }
        $open = array_values(array_filter($sets, fn (array $set) => $set['status'] === ExamSetOverview::STATUS_OPEN));
        $next = array_values(array_filter($sets, fn (array $set) => $set['status'] === ExamSetOverview::STATUS_NOT_STARTED && $set['starts_on'] !== null));
        $line = $open !== [] ? 'Teachers enter marks in the open exam '.(count($open) === 1 ? 'set' : 'sets').'.' : 'No exam set is open.';
        if ($next !== []) {
            $line .= ' '.$next[0]['name'].' starts on '.$next[0]['starts_on']->format('j F').'.';
        }

        return $line;
    }

    /** @return array{index: string, show: string, create: string} */
    private function routeNames(bool $isTeacher): array
    {
        return $isTeacher
            ? ['index' => 'teacher.exam-sets.index', 'show' => 'teacher.exam-sets.show', 'create' => 'teacher.exam-sets.create']
            : ['index' => 'admin.exam-sets.index', 'show' => 'admin.exam-sets.show', 'create' => 'admin.exam-sets.create'];
    }

    /** @return array{0: User, 1: School, 2: ?AcademicYear, 3: bool} */
    private function context(): array
    {
        $user = Auth::user();
        $school = School::findOrFail((int) $user->school_id);
        $year = AcademicYear::query()
            ->where('school_id', $school->id)
            ->where('status', 1)
            ->first();

        return [$user, $school, $year, (int) $user->usergroup_id === 5];
    }

    /** @return Collection<int, Section> */
    private function classes(User $user, School $school, ?AcademicYear $year, bool $isTeacher)
    {
        $base = $this->sets->baseSections($school);

        if (! $isTeacher) {
            return $base;
        }

        $sectionIds = $year ? $this->authorization->sectionIdsForClassTeacher($user, (int) $school->id, (int) $year->id) : [];

        return $base->filter(fn ($section) => in_array($section->id, $sectionIds, true))->values();
    }

    /**
     * Classes grouped by the standard they belong to this year, ordered by
     * standards.order (nursery before primary before o-level). Each class
     * carries its own streams, so the blade can put them behind one <details>.
     *
     * @param  Collection<int, Section>  $classes
     * @return list<array{key: string, label: string, classes: list<array{id: int, name: string, streams: list<array{id: int, name: string, label: string}>}>}>
     */
    private function classGroups(School $school, ?AcademicYear $year, Collection $classes): array
    {
        if ($classes->isEmpty()) {
            return [];
        }

        // standards_link is where a section's level lives; its id keeps the
        // class order the school set up (Primary One before Primary Two).
        $links = StandardLink::query()
            ->where('school_id', $school->id)
            ->when($year, fn ($q) => $q->where('academic_year_id', $year->id))
            ->whereIn('section_id', $classes->pluck('id')->map(fn ($id) => (int) $id)->all())
            ->orderBy('id')
            ->get(['id', 'section_id', 'standard_id']);

        $standardOf = [];
        $linkOrder = [];
        foreach ($links as $link) {
            $sectionId = (int) $link->section_id;
            if (isset($standardOf[$sectionId])) {
                continue;
            }
            $standardOf[$sectionId] = (int) $link->standard_id;
            $linkOrder[$sectionId] = (int) $link->id;
        }

        $standards = Standard::query()
            ->where('school_id', $school->id)
            ->orderBy('order')
            ->orderBy('id')
            ->get()
            ->keyBy('id');

        $streamsByBase = $this->streamsFor($school, $classes)->groupBy(
            fn (Section $stream) => $this->baseIdFor((string) $stream->name, $classes)
        );

        /** @var array<string, array{key: string, label: string, order: int, classes: list<array>}> $groups */
        $groups = [];

        foreach ($classes as $class) {
            $classId = (int) $class->id;
            $standard = $standards->get($standardOf[$classId] ?? 0);
            $key = $standard ? 'level-'.$standard->id : 'other';
            $order = $standard ? (int) ($standard->order ?? 0) : PHP_INT_MAX;

            $groups[$key] ??= [
                'key' => $key,
                'label' => $standard ? ucfirst((string) $standard->name) : 'Other classes',
                'order' => $order,
                'classes' => [],
            ];

            $groups[$key]['classes'][] = [
                'id' => $classId,
                'name' => (string) $class->name,
                'sort' => $linkOrder[$classId] ?? PHP_INT_MAX,
                'streams' => $streamsByBase->get($classId, collect())
                    ->map(fn (Section $stream) => [
                        'id' => (int) $stream->id,
                        'name' => (string) $stream->name,
                        'label' => $this->streamLabel((string) $class->name, (string) $stream->name),
                    ])
                    ->values()
                    ->all(),
            ];
        }

        $groups = array_values($groups);
        usort($groups, fn ($a, $b) => [$a['order'], $a['classes'][0]['sort']] <=> [$b['order'], $b['classes'][0]['sort']]);

        return array_map(function (array $group) {
            usort($group['classes'], fn ($a, $b) => [$a['sort'], $a['id']] <=> [$b['sort'], $b['id']]);
            $group['classes'] = array_map(function (array $class) {
                unset($class['sort']);

                return $class;
            }, $group['classes']);

            return $group;
        }, $groups);
    }

    /**
     * The streams of the given classes: sections named "{class} {label}".
     *
     * @param  Collection<int, Section>  $classes
     * @return Collection<int, Section>
     */
    private function streamsFor(School $school, Collection $classes)
    {
        if ($classes->isEmpty()) {
            return collect();
        }

        return Section::query()
            ->where('school_id', $school->id)
            ->where('status', 1)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->filter(fn (Section $section) => $this->baseIdFor((string) $section->name, $classes) !== null)
            ->values();
    }

    /** The class a section belongs to, by name prefix; null when it is a class itself. */
    private function baseIdFor(string $sectionName, Collection $classes): ?int
    {
        $match = null;
        $matchLength = 0;

        foreach ($classes as $class) {
            $prefix = trim((string) $class->name).' ';
            if ($sectionName !== trim((string) $class->name) && str_starts_with($sectionName, $prefix) && strlen($prefix) > $matchLength) {
                $match = (int) $class->id;
                $matchLength = strlen($prefix);
            }
        }

        return $match;
    }

    private function streamLabel(string $className, string $streamName): string
    {
        $prefix = trim($className).' ';

        return str_starts_with($streamName, $prefix) ? trim(substr($streamName, strlen($prefix))) : $streamName;
    }

    private function currentTermId(School $school): int
    {
        $current = AcademicTerm::query()
            ->where('school_id', $school->id)
            ->where('status', 'current')
            ->orderBy('starts_on')
            ->value('id');

        return (int) ($current ?? AcademicTerm::query()->where('school_id', $school->id)->orderBy('starts_on')->value('id'));
    }

    /**
     * Types checked by default: the school's own toggles when it has any,
     * otherwise every visible type.
     *
     * @return list<int>
     */
    private function defaultTypeIds(School $school): array
    {
        $types = ExamType::visibleToSchool($school->id)->orderBy('id')->get();
        $prefs = $school->exam_type_preferences;

        if (is_array($prefs) && $prefs !== []) {
            return $types->filter(function (ExamType $type) use ($prefs) {
                $value = $prefs[(string) $type->id] ?? $prefs[$type->id] ?? null;

                return $value !== null && filter_var($value, FILTER_VALIDATE_BOOLEAN);
            })->pluck('id')->all();
        }

        return $types->pluck('id')->all();
    }
}
