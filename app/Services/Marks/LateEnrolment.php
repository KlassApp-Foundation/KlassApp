<?php

namespace App\Services\Marks;

use App\Models\Academics\Marks;
use App\Models\MarksRelease;
use Carbon\CarbonInterface;

/**
 * A released sitting keeps the learners it was released with. A learner enrolled in the class after
 * the sitting was released, with no mark on it, is left out of it everywhere the sitting is shown (the
 * results and the teacher's marks sheet), so their "not entered (0)" does not change a released
 * average, out-of or position. Enrolment is the learner's academic row's created_at; the release time
 * is the earliest release of each sitting for the class (released or reopened).
 */
final class LateEnrolment
{
    /**
     * When the last of these sittings was first released to the class, or null when any of them is
     * not released (then everyone enrolled now belongs on it).
     *
     * @param  list<int>  $examTypeIds
     */
    public function cutoff(int $schoolId, int $sectionId, int $academicTermId, array $examTypeIds): ?CarbonInterface
    {
        $examTypeIds = array_values(array_unique(array_filter(array_map('intval', $examTypeIds))));
        if ($examTypeIds === []) {
            return null;
        }

        $releasedAt = [];
        $releases = MarksRelease::query()
            ->with(['standardLink', 'exam'])
            ->where('school_id', $schoolId)
            ->whereIn('status', [MarksRelease::STATUS_RELEASED, MarksRelease::STATUS_REOPENED])
            ->whereNotNull('released_at')
            ->whereHas('exam', fn ($sitting) => $sitting
                ->where('school_id', $schoolId)
                ->where('academic_term_id', $academicTermId)
                ->whereIn('exam_type_id', $examTypeIds))
            ->get()
            ->filter(fn (MarksRelease $release) => $release->scope === 'school'
                || (int) ($release->standardLink?->section_id ?: $release->exam?->section_id) === $sectionId);
        foreach ($releases as $release) {
            $typeId = (int) $release->exam->exam_type_id;
            if (! isset($releasedAt[$typeId]) || $release->released_at->lessThan($releasedAt[$typeId])) {
                $releasedAt[$typeId] = $release->released_at;
            }
        }

        return count($releasedAt) < count($examTypeIds) ? null : collect($releasedAt)->max();
    }

    /**
     * The learners with a mark on any of these exams, as a set keyed by learner id.
     *
     * @param  list<int>  $examIds
     * @return array<int, true>
     */
    public function marked(int $schoolId, array $examIds): array
    {
        $examIds = array_values(array_filter(array_map('intval', $examIds)));
        if ($examIds === []) {
            return [];
        }

        return Marks::query()
            ->where('school_id', $schoolId)
            ->whereIn('exam_id', $examIds)
            ->pluck('student_id')
            ->mapWithKeys(fn ($id) => [(int) $id => true])
            ->all();
    }

    public function isLate(?CarbonInterface $enrolledAt, bool $marked, CarbonInterface $cutoff): bool
    {
        return ! $marked && $enrolledAt !== null && $enrolledAt->greaterThan($cutoff);
    }
}
