<?php

/**
 * SPDX-License-Identifier: MIT
 */

namespace App\Services\Students;

use App\Models\StudentParentLink;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The one rule for "this learner has a parent" (AGENTS.md rule 40).
 *
 * A learner's parent is a parent account linked to the learner in this school:
 * - the link row belongs to the school, is active (status 1) and is not deleted;
 * - the parent account exists, is a parent (usergroup 7), is active and is not deleted;
 * - the parent belongs to this school, or to no school (parents created through WhatsApp
 *   have no school of their own; the link row is what ties them to this school).
 *
 * The student list's rows, its "No parent" count and filter, the student profile and the
 * teacher dashboard all read parents here, so they cannot disagree about one learner.
 */
final class LearnerParents
{
    /**
     * Link rows that count as "this learner has a parent" in the school.
     *
     * @return Builder<StudentParentLink>
     */
    public static function links(int $schoolId): Builder
    {
        return StudentParentLink::query()
            ->where('student_parent_links.school_id', $schoolId)
            ->where('student_parent_links.status', 1)
            ->whereNotNull('student_parent_links.parent_id')
            ->whereHas('userParent', function (Builder $parent) use ($schoolId) {
                $parent->where('status', 'active')
                    ->where(function (Builder $school) use ($schoolId) {
                        $school->whereNull('school_id')->orWhere('school_id', $schoolId);
                    });
            });
    }

    /**
     * Ids of the learners with at least one parent, as a subquery for whereIn / whereNotIn.
     *
     * @return Builder<StudentParentLink>
     */
    public static function studentIds(int $schoolId): Builder
    {
        // No NULL ids: "NOT IN" a list holding NULL matches nothing.
        return self::links($schoolId)
            ->whereNotNull('student_parent_links.student_id')
            ->select('student_parent_links.student_id');
    }

    /**
     * The learner's parents in the school, oldest link first.
     *
     * @return Collection<int, User>
     */
    public static function of(int $schoolId, int $studentId): Collection
    {
        return self::links($schoolId)
            ->where('student_parent_links.student_id', $studentId)
            ->with('userParent.userprofile')
            ->orderBy('student_parent_links.id')
            ->get()
            ->map(fn (StudentParentLink $link) => $link->userParent)
            ->filter()
            ->unique('id')
            ->values();
    }

    /**
     * Parents for many learners at once, keyed by learner id.
     *
     * @param  list<int>  $studentIds
     * @return Collection<int, Collection<int, User>>
     */
    public static function forStudents(int $schoolId, array $studentIds): Collection
    {
        if ($studentIds === []) {
            return collect();
        }

        return self::links($schoolId)
            ->whereIn('student_parent_links.student_id', $studentIds)
            ->with('userParent.userprofile')
            ->orderBy('student_parent_links.id')
            ->get()
            ->groupBy(fn (StudentParentLink $link) => (int) $link->student_id)
            ->map(fn (Collection $links) => $links->map(fn (StudentParentLink $link) => $link->userParent)
                ->filter()->unique('id')->values());
    }
}
