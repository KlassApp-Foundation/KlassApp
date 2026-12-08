<?php

namespace App\Support;

use App\Helpers\SiteHelper;
use App\Models\AcademicYear;

/** The year the class pages open on: the current year (status 1), else the newest year. */
final class ClassRosterYear
{
    public static function default(int $schoolId): ?int
    {
        $current = SiteHelper::getAcademicYear($schoolId);
        if ($current !== null) {
            return (int) $current->id;
        }

        $latest = AcademicYear::query()->where('school_id', $schoolId)->orderByDesc('start_date')->orderByDesc('id')->value('id');

        return $latest !== null ? (int) $latest : null;
    }
}
