<?php

namespace App\Services\Promotion;

use App\Models\Academics\Exam;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Promotion;
use App\Models\Section;
use App\Models\StandardLink;
use App\Models\StudentAcademic;
use App\Models\StudentPromotionRules;
use App\Services\Marks\SittingReleaseLock;
use App\Services\Marks\TermSittings;
use App\Services\Results\ResultsQuery;
use App\Services\Results\ResultsService;
use App\Services\Results\ResultStudent;
use App\Support\ClassLevelOrder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Promotes one class at the end of its academic year, from the released final sitting of the year's
 * last term (TermSittings: the term's last sitting for that class, such as End of Term III, never an
 * earlier one such as Mid Term III).
 *
 * Every learner of the class in that year moves to the next academic year: to the next class
 * (ClassLevelOrder: Baby, Middle, Top Class, P.1 to P.7, S.1 to S.6) when they meet the class's
 * promotion rule, or into the same class again when they do not. With no rule, every learner is
 * promoted. A learner who cannot be placed (top class, or no result to check against the rule) is
 * not moved and is named in the result. The learner gets a new academic row for the next year;
 * the old year's row stays, so this year's rosters, sheets, released results and the parent's page
 * are unchanged. A learner who already has a next-year row is not promoted again.
 * The next year's stream is created when it does not exist yet, with the same stream name.
 */
class ClassPromotion
{
    public function __construct(
        private ResultsService $results,
        private SittingReleaseLock $releases,
        private TermSittings $sittings,
    ) {
    }

    /** @throws ValidationException when the sitting cannot be used for promotion */
    public function promote(int $schoolId, int $sectionId, int $academicTermId, int $examTypeId): PromotionResult
    {
        $section = Section::query()->where('school_id', $schoolId)->whereKey($sectionId)->firstOrFail();
        $term = AcademicTerm::query()->where('school_id', $schoolId)->whereKey($academicTermId)->firstOrFail();
        $year = AcademicYear::query()->where('school_id', $schoolId)->whereKey($term->academic_year_id)->firstOrFail();

        if (! $this->isLastTerm($term)) {
            $this->refuse("Promotion runs from the last term of the year. {$term->name} is not the last term of {$year->name}.");
        }

        $final = $this->sittings->last($schoolId, $term, $section);
        if ($final === null || (int) $final->id !== $examTypeId) {
            $this->refuse($final === null
                ? "{$section->name} has no sitting in {$term->name} to promote from."
                : "Promotion runs from {$final->name}, the last sitting of {$term->name}. Release {$final->name} for {$section->name}, then promote from it.");
        }

        $nextYear = $this->nextYear($year);
        if ($nextYear === null) {
            $this->refuse("Add the next academic year first. Learners are promoted into the year after {$year->name}.");
        }

        $exam = Exam::query()
            ->where('school_id', $schoolId)
            ->where('section_id', $section->id)
            ->where('academic_term_id', $term->id)
            ->where('exam_type_id', $examTypeId)
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->first();
        if ($exam === null || $this->releases->released($exam, (int) $section->id) === null) {
            $this->refuse("Release these marks first. Promotion uses the released results of {$section->name}.");
        }

        $academics = StudentAcademic::query()
            ->where('school_id', $schoolId)
            ->where('academic_year_id', $year->id)
            ->whereHas('standardLink', fn ($link) => $link->where('school_id', $schoolId)->where('section_id', $section->id))
            ->whereHas('user', fn ($user) => $user->where('status', 'active')->where('usergroup_id', 6))
            ->whereNotExists(fn ($placed) => $placed->selectRaw('1')->from('student_academics as placed')
                ->whereColumn('placed.user_id', 'student_academics.user_id')
                ->where('placed.school_id', $schoolId)
                ->where('placed.academic_year_id', $nextYear->id)
                ->whereNull('placed.deleted_at'))
            ->with(['user', 'standardLink'])
            ->orderBy('id')
            ->get()
            ->unique('user_id');

        $nextSection = $this->nextClass($schoolId, $section);
        $rules = StudentPromotionRules::query()->where('school_id', $schoolId)->where('section_id', $section->id)->get();
        $standings = $rules->isEmpty() ? collect() : $this->standings($schoolId, $section, $term, $examTypeId);

        $result = new PromotionResult($section->name, $nextSection?->name, (string) $nextYear->name);
        if ($academics->isEmpty()) {
            return $result;
        }

        DB::transaction(function () use ($academics, $schoolId, $section, $nextSection, $year, $nextYear, $rules, $standings, $exam, $result) {
            foreach ($academics as $academic) {
                $name = $this->name($academic);
                $standing = $standings->get((int) $academic->user_id);

                if ($rules->isNotEmpty() && ($standing === null || $standing->average === null)) {
                    $result->notMoved($name, 'no result in this sitting to check against the promotion rule');

                    continue;
                }

                $promoted = $rules->isEmpty() || $this->meetsAnyRule($rules, $standing);
                $target = $promoted ? $nextSection : $section;
                if ($target === null) {
                    $result->notMoved($name, "{$section->name} is the top class, so there is no next class");

                    continue;
                }

                $link = $this->streamFor($schoolId, $target, $nextYear, $academic->standardLink);
                if ($link === null) {
                    $result->notMoved($name, "{$target->name} has no stream yet. Add a {$target->name} stream in Classes first");

                    continue;
                }

                $this->record($academic, $schoolId, $section, $year, $nextYear, $link, $exam, $promoted);
                $this->placeInNextYear($academic, $schoolId, $nextYear, $link);
                $promoted ? $result->promoted() : $result->repeated();
            }
        });

        Cache::forget('standardLinkList'.$schoolId.'_'.$nextYear->id);
        Cache::forget('standardLinkList'.$schoolId.'_'.$year->id);

        return $result;
    }

    /** The class after this one on the school's ladder, or null at the top of primary or secondary. */
    public function nextClass(int $schoolId, Section $section): ?Section
    {
        [$group, $rank] = ClassLevelOrder::sortKey((string) $section->name);
        $wanted = match (true) {
            $group === 0 && $rank < 3 => [0, $rank + 1],
            $group === 0 && $rank === 3 => [1, 1],
            $group === 1 && $rank >= 1 && $rank < 7 => [1, $rank + 1],
            $group === 2 && $rank >= 1 && $rank < 6 => [2, $rank + 1],
            default => null,
        };
        if ($wanted === null) {
            return null;
        }

        return Section::query()
            ->where('school_id', $schoolId)
            ->orderBy('id')
            ->get()
            ->first(function (Section $candidate) use ($wanted) {
                [$group, $rank] = ClassLevelOrder::sortKey((string) $candidate->name);

                return $group === $wanted[0] && $rank === $wanted[1];
            });
    }

    /** Whether the sheet for this sitting offers promotion: the last term's final sitting only. */
    public function offeredFor(AcademicTerm $term, ?Section $section, int $examTypeId): bool
    {
        if ($section === null || ! $this->isLastTerm($term)) {
            return false;
        }
        $final = $this->sittings->last((int) $term->school_id, $term, $section);

        return $final !== null && (int) $final->id === $examTypeId;
    }

    public function isLastTerm(AcademicTerm $term): bool
    {
        $last = AcademicTerm::query()
            ->where('school_id', $term->school_id)
            ->where('academic_year_id', $term->academic_year_id)
            ->orderByDesc('ends_on')
            ->orderByDesc('id')
            ->first();

        return $last !== null && (int) $last->id === (int) $term->id;
    }

    public function nextYear(AcademicYear $year): ?AcademicYear
    {
        return AcademicYear::query()
            ->where('school_id', $year->school_id)
            ->where('start_date', '>', $year->start_date)
            ->orderBy('start_date')
            ->first();
    }

    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['promotion' => $message]);
    }

    /** @return Collection<int, ResultStudent> keyed by learner id */
    private function standings(int $schoolId, Section $section, AcademicTerm $term, int $examTypeId): Collection
    {
        $sheet = $this->results->sheet(new ResultsQuery($schoolId, (int) $section->id, (int) $term->id, examTypeId: $examTypeId));

        return collect($sheet->students)->keyBy(fn (ResultStudent $student) => $student->studentId);
    }

    /** Rules are alternatives, as before: meeting one is enough. */
    private function meetsAnyRule(Collection $rules, ResultStudent $standing): bool
    {
        $points = collect($standing->cells)->sum(fn ($cell) => (int) ($cell->points ?? 0));

        return $rules->contains(fn (StudentPromotionRules $rule) => match ($rule->rule_type) {
            'average' => $rule->min_average !== null && $standing->average !== null && $standing->average >= (float) $rule->min_average,
            'aggregate' => $rule->min_aggregate !== null && $standing->aggregate !== null && $standing->aggregate <= (int) $rule->min_aggregate,
            'points' => $rule->min_points !== null && $points >= (int) $rule->min_points,
            default => false,
        });
    }

    /** The learner's next-year row, created from this year's, which is left as it is. */
    private function placeInNextYear(StudentAcademic $academic, int $schoolId, AcademicYear $nextYear, StandardLink $link): void
    {
        $next = StudentAcademic::query()
            ->where('school_id', $schoolId)
            ->where('user_id', $academic->user_id)
            ->where('academic_year_id', $nextYear->id)
            ->first();
        if ($next === null) {
            $next = $academic->replicate(['id', 'created_at', 'updated_at']);
            $next->academic_year_id = $nextYear->id;
        }
        $next->standardLink_id = $link->id;
        $next->save();
    }

    /** The next year's stream of the target class with the learner's stream name, created when missing. */
    private function streamFor(int $schoolId, Section $target, AcademicYear $nextYear, ?StandardLink $from): ?StandardLink
    {
        $stream = $from?->stream;
        $links = StandardLink::query()
            ->where('school_id', $schoolId)
            ->where('academic_year_id', $nextYear->id)
            ->where('section_id', $target->id)
            ->orderBy('id')
            ->get();

        $same = $links->first(fn (StandardLink $link) => (string) $link->stream === (string) $stream);
        if ($same !== null) {
            return $same;
        }
        if ($links->count() === 1 && ($stream === null || $stream === '')) {
            return $links->first();
        }

        $model = StandardLink::query()
            ->where('school_id', $schoolId)
            ->where('section_id', $target->id)
            ->orderByDesc('academic_year_id')
            ->orderBy('id')
            ->first();
        $standardId = $model?->standard_id ?? ((int) $from?->section_id === (int) $target->id ? $from?->standard_id : null);
        if ($standardId === null) {
            return null;
        }

        return StandardLink::create([
            'school_id' => $schoolId,
            'academic_year_id' => $nextYear->id,
            'standard_id' => $standardId,
            'section_id' => $target->id,
            'class_teacher_id' => null,
            'stream' => $stream,
            'sub_group' => $model?->sub_group,
            'status' => 1,
        ]);
    }

    private function record(StudentAcademic $academic, int $schoolId, Section $section, AcademicYear $year, AcademicYear $nextYear, StandardLink $link, Exam $exam, bool $promoted): void
    {
        Promotion::query()->updateOrCreate(
            ['user_id' => $academic->user_id, 'next_section_id' => $link->section_id],
            [
                'school_id' => $schoolId,
                'current_academic_year_id' => $year->id,
                'current_standard_id' => (int) ($academic->standardLink?->standard_id ?? $link->standard_id),
                'current_section_id' => $section->id,
                'exam_id' => $exam->id,
                'next_academic_year_id' => $nextYear->id,
                'next_standard_id' => $link->standard_id,
                'comments' => $promoted ? "Promoted to {$link->section?->name}" : "Repeats {$section->name}",
            ],
        )->forceFill(['status' => 1])->save();
    }

    private function name(StudentAcademic $academic): string
    {
        $user = $academic->user;

        return trim((string) ($user?->name ?? '')) !== '' ? (string) $user->name : 'Learner '.$academic->user_id;
    }
}
