<?php

namespace App\Services\Marks;

use App\Models\Academics\Exam;
use App\Models\Academics\ExamType;
use App\Models\AcademicTerm;
use App\Models\Section;

/**
 * The sittings (exam sets) of a term in the order the school holds them: earliest scheduled date
 * first, sittings with no date last, ties by exam type. The marks sheet shows them as tabs in this
 * order, and the last one is the term's final sitting (ClassPromotion runs only from the final
 * sitting of the year's last term).
 */
class TermSittings
{
    /** @return list<ExamType> */
    public function inOrder(int $schoolId, ?AcademicTerm $term, ?Section $section): array
    {
        if ($term === null) {
            return [];
        }

        $exams = Exam::query()
            ->where('school_id', $schoolId)
            ->where('academic_term_id', $term->id)
            ->when($section !== null, fn ($query) => $query->where('section_id', $section->id))
            ->whereNull('deleted_at')
            ->whereNotNull('exam_type_id')
            ->get(['id', 'exam_type_id', 'scheduled_at']);

        if ($exams->isEmpty()) {
            return [];
        }

        $types = ExamType::query()
            ->visibleToSchool($schoolId)
            ->whereIn('id', $exams->pluck('exam_type_id')->unique()->all())
            ->get()
            ->keyBy(fn (ExamType $type): int => (int) $type->id);

        $earliest = [];
        foreach ($exams as $exam) {
            $typeId = (int) $exam->exam_type_id;
            if (! $types->has($typeId)) {
                continue;
            }
            $when = $exam->scheduled_at?->getTimestamp();
            $known = array_key_exists($typeId, $earliest);
            if (! $known || ($when !== null && ($earliest[$typeId] === null || $when < $earliest[$typeId]))) {
                $earliest[$typeId] = $when;
            }
        }

        uksort($earliest, function (int $left, int $right) use ($earliest): int {
            $leftWhen = $earliest[$left];
            $rightWhen = $earliest[$right];
            if ($leftWhen === $rightWhen) {
                return $left <=> $right;
            }
            if ($leftWhen === null) {
                return 1;
            }
            if ($rightWhen === null) {
                return -1;
            }

            return $leftWhen <=> $rightWhen;
        });

        $tabs = [];
        foreach (array_keys($earliest) as $typeId) {
            $tabs[] = $types->get($typeId);
        }

        return $tabs;
    }

    public function last(int $schoolId, AcademicTerm $term, Section $section): ?ExamType
    {
        $sittings = $this->inOrder($schoolId, $term, $section);

        return $sittings === [] ? null : $sittings[array_key_last($sittings)];
    }
}
