<?php

namespace App\Services\Marks;

use App\Models\Academics\Exam;
use App\Models\MarksRelease;

/**
 * A sitting's marks are held once a release for that sitting and class is scheduled, sending or
 * released (owner decision of 7 December: marks lock once a release is scheduled). Held marks are
 * not returned or reopened subject by subject; the only way to change them is the correction on the
 * release itself (MarksReleaseController::reopen), which records a reason and reopens the release.
 */
class SittingReleaseLock
{
    public const HOLDING_STATUSES = [
        MarksRelease::STATUS_SCHEDULED,
        MarksRelease::STATUS_SENDING,
        MarksRelease::STATUS_RELEASED,
    ];

    /** The release that holds this exam's marks for the class, or null when none does. */
    public function holding(Exam $exam, int $classId, ?int $exceptReleaseId = null): ?MarksRelease
    {
        return $this->covering($exam, $classId, self::HOLDING_STATUSES, $exceptReleaseId);
    }

    /** The release that has released this exam's sitting to the class, or null when none has. */
    public function released(Exam $exam, int $classId): ?MarksRelease
    {
        return $this->covering($exam, $classId, [MarksRelease::STATUS_RELEASED]);
    }

    /** @param list<string> $statuses */
    private function covering(Exam $exam, int $classId, array $statuses, ?int $exceptReleaseId = null): ?MarksRelease
    {
        return MarksRelease::query()
            ->with(['standardLink', 'exam'])
            ->where('school_id', (int) $exam->school_id)
            ->whereIn('status', $statuses)
            ->when($exceptReleaseId !== null, fn ($query) => $query->whereKeyNot($exceptReleaseId))
            ->whereHas('exam', fn ($sitting) => $sitting
                ->where('school_id', (int) $exam->school_id)
                ->where('exam_type_id', $exam->exam_type_id)
                ->where('academic_term_id', $exam->academic_term_id))
            ->orderByDesc('id')
            ->get()
            ->first(fn (MarksRelease $release) => $release->scope === 'school'
                || (int) ($release->standardLink?->section_id ?: $release->exam?->section_id) === $classId);
    }
}
