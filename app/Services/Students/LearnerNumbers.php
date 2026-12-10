<?php

/**
 * SPDX-License-Identifier: MIT
 */

namespace App\Services\Students;

use App\Models\StudentAcademic;
use App\Models\User;
use App\Models\Userprofile;
use App\Services\StudentIdGeneratorService;
use Illuminate\Database\Eloquent\Builder;

/**
 * A learner's three numbers, held once on the learner and never on a year's class row:
 * - the KLS number on users.registration_number (unique across all schools),
 * - the LIN (Learner Identification Number) on userprofiles.LIN (unique),
 * - the SchoolPay number on userprofiles.school_pay_number (unique within a school).
 *
 * Every form, import, tool and lookup reads and writes them here, so promotion can copy a
 * learner's class row into the next year without copying a number that must stay unique.
 */
final class LearnerNumbers
{
    public const KLS = 'kls';

    public const LIN = 'lin';

    public const SCHOOL_PAY = 'school_pay';

    /** Blank input is no number. */
    public static function clean(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    public static function kls(?User $learner): ?string
    {
        return self::clean($learner?->registration_number);
    }

    public static function lin(?User $learner): ?string
    {
        return self::clean($learner?->userprofile?->LIN);
    }

    public static function schoolPay(?User $learner): ?string
    {
        return self::clean($learner?->userprofile?->school_pay_number);
    }

    /**
     * Store the numbers given. A key that is present is written (blank clears a LIN or a SchoolPay
     * number); a key that is left out is not touched. The KLS number is never cleared or replaced:
     * a learner keeps the KLS number they were given.
     *
     * @param  array{kls?: ?string, lin?: ?string, school_pay?: ?string}  $numbers
     */
    public static function store(User $learner, array $numbers): void
    {
        if (array_key_exists(self::KLS, $numbers)) {
            $kls = self::clean($numbers[self::KLS]);
            if ($kls !== null && self::kls($learner) === null) {
                $learner->forceFill(['registration_number' => strtoupper($kls)])->save();
            }
        }

        $profileValues = [];
        if (array_key_exists(self::LIN, $numbers)) {
            $lin = self::clean($numbers[self::LIN]);
            $profileValues['LIN'] = $lin === null ? null : strtoupper($lin);
        }
        if (array_key_exists(self::SCHOOL_PAY, $numbers)) {
            $profileValues['school_pay_number'] = self::clean($numbers[self::SCHOOL_PAY]);
        }
        if ($profileValues === []) {
            return;
        }

        $profile = $learner->userprofile()->first();
        if ($profile === null) {
            if (array_filter($profileValues) === []) {
                return;
            }
            $profile = new Userprofile([
                'user_id' => $learner->id,
                'school_id' => $learner->school_id,
                'usergroup_id' => $learner->usergroup_id ?: 6,
            ]);
        }
        $profile->forceFill($profileValues)->save();
        $learner->setRelation('userprofile', $profile);
    }

    /**
     * Replace a learner's KLS number: only for the admin's roster form, which checks the number is
     * free first. The legacy copy on the profile follows.
     */
    public static function replaceKls(User $learner, string $kls): void
    {
        $kls = strtoupper(trim($kls));
        $learner->forceFill(['registration_number' => $kls])->save();
        $learner->userprofile?->forceFill(['registration_number' => $kls])->save();
    }

    /** Give the learner a KLS number when they have none, and return it. */
    public static function ensureKls(User $learner): string
    {
        return StudentIdGeneratorService::ensureForStudent($learner);
    }

    /** The learner with this KLS number, in any school, or in the given school. */
    public static function learnerByKls(string $kls, ?int $schoolId = null): ?User
    {
        $kls = self::clean($kls);
        if ($kls === null) {
            return null;
        }

        return self::one(User::query()
            ->where('registration_number', strtoupper($kls))
            ->when($schoolId !== null, fn (Builder $q) => $q->where('school_id', $schoolId)));
    }

    /** The learner with this LIN, in any school, or in the given school. */
    public static function learnerByLin(string $lin, ?int $schoolId = null): ?User
    {
        $lin = self::clean($lin);
        if ($lin === null) {
            return null;
        }

        return self::one(User::query()
            ->whereHas('userprofile', fn (Builder $p) => $p->where('LIN', strtoupper($lin)))
            ->when($schoolId !== null, fn (Builder $q) => $q->where('school_id', $schoolId)));
    }

    /**
     * The learner with this SchoolPay number. SchoolPay numbers are unique within a school, so a
     * lookup without a school that finds the number in two schools finds no one (rule 4: never
     * force an ambiguous match).
     */
    public static function learnerBySchoolPay(string $code, ?int $schoolId = null): ?User
    {
        $code = self::clean($code);
        if ($code === null) {
            return null;
        }

        return self::one(User::query()
            ->whereHas('userprofile', fn (Builder $p) => $p->where('school_pay_number', $code)
                ->when($schoolId !== null, fn (Builder $pq) => $pq->where('school_id', $schoolId)))
            ->when($schoolId !== null, fn (Builder $q) => $q->where('school_id', $schoolId)));
    }

    /**
     * The class row a number lookup lands on: the learner's row in the current year, or their
     * newest row when the current year has none.
     */
    /**
     * Whether another learner already holds this LIN (unique everywhere) or this SchoolPay number
     * (unique within the school). Forms use it to answer with an error instead of a database
     * error from the unique key.
     */
    public static function takenByAnother(string $kind, mixed $value, int $schoolId, ?int $exceptUserId = null): bool
    {
        $value = self::clean($value);
        if ($value === null) {
            return false;
        }
        $query = Userprofile::withTrashed()
            ->when($exceptUserId !== null, fn (Builder $q) => $q->where('user_id', '!=', $exceptUserId));

        return match ($kind) {
            self::LIN => $query->where('LIN', strtoupper($value))->exists(),
            self::SCHOOL_PAY => $query->where('school_id', $schoolId)->where('school_pay_number', $value)->exists(),
            default => throw new \InvalidArgumentException("Unknown learner number: {$kind}"),
        };
    }

    public static function classRow(?User $learner): ?StudentAcademic
    {
        if ($learner === null) {
            return null;
        }

        return $learner->studentAcademicLatest()->first()
            ?? StudentAcademic::query()->where('user_id', $learner->id)->whereNull('deleted_at')->orderByDesc('id')->first();
    }

    /** One match or none. */
    private static function one(Builder $query): ?User
    {
        $found = $query->limit(2)->get();

        return $found->count() === 1 ? $found->first() : null;
    }
}
