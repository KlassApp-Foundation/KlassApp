<?php

namespace App\Services;

use App\Helpers\SiteHelper;
use App\Models\Section;
use App\Models\StandardLink;
use App\Models\TeacherProfile;
use App\Models\Teacherlink;
use App\Models\User;

/**
 * Which classes (standards_link rows) a signed-in person may see.
 *
 * School admins and sub-admins, and teachers designated principal or vice principal, see every
 * class of their own school. Any other teacher sees the streams they are class teacher of, every
 * stream of a class they head (sections.class_teacher_id) and the streams they teach a subject
 * in. Nobody sees another school's classes.
 */
class ClassAccess
{
    /** usergroups that see every class of their school */
    public const SCHOOL_WIDE_GROUPS = [3, 4];

    /** teacher designations that see every class of their school */
    public const SCHOOL_WIDE_DESIGNATIONS = ['principal', 'vice_principal'];

    public function canView(User $user, ?StandardLink $link): bool
    {
        if (! $link || (int) $user->school_id <= 0 || (int) $user->school_id !== (int) $link->school_id) {
            return false;
        }

        $ids = $this->classIdsFor($user, (int) $link->academic_year_id);

        return $ids === null || in_array((int) $link->id, $ids, true);
    }

    public function seesWholeSchool(User $user): bool
    {
        if (in_array((int) $user->usergroup_id, self::SCHOOL_WIDE_GROUPS, true)) {
            return true;
        }

        return (int) $user->usergroup_id === 5 && TeacherProfile::query()
            ->where('school_id', $user->school_id)
            ->where('user_id', $user->id)
            ->whereIn('designation', self::SCHOOL_WIDE_DESIGNATIONS)
            ->exists();
    }

    /**
     * The class ids this person may see in one academic year (the current one by default),
     * or null when they see every class of their school.
     *
     * @return list<int>|null
     */
    public function classIdsFor(User $user, ?int $academicYearId = null): ?array
    {
        $schoolId = (int) $user->school_id;
        if ($schoolId <= 0) {
            return [];
        }
        if ($this->seesWholeSchool($user)) {
            return null;
        }
        if ((int) $user->usergroup_id !== 5) {
            return [];
        }

        $academicYearId ??= SiteHelper::getAcademicYear($schoolId)?->id;
        if (! $academicYearId) {
            return [];
        }

        $headedSections = Section::query()
            ->where('school_id', $schoolId)
            ->where('class_teacher_id', $user->id)
            ->where('status', 1)
            ->pluck('id');

        $subjectLinks = Teacherlink::query()
            ->where('school_id', $schoolId)
            ->where('academic_year_id', $academicYearId)
            ->where('teacher_id', $user->id)
            ->pluck('standardLink_id');

        return StandardLink::query()
            ->where('school_id', $schoolId)
            ->where('academic_year_id', $academicYearId)
            ->where(function ($q) use ($user, $headedSections, $subjectLinks) {
                $q->where('class_teacher_id', $user->id)
                    ->orWhereIn('section_id', $headedSections)
                    ->orWhereIn('id', $subjectLinks);
            })
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }
}
